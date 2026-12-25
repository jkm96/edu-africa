<?php

namespace App\Services\Submission;

use App\Http\Requests\Submission\BulkReviewRequest;
use App\Http\Requests\Submission\ImportSubmissionsRequest;
use App\Http\Requests\Submission\StoreSubmissionRequest;
use App\Http\Requests\Submission\SubmissionQueryRequest;
use App\Http\Resources\SubmissionResource;
use App\Jobs\CheckSubmission;
use App\Jobs\ProcessSubmissionBatch;
use App\Mail\ConfirmSubmission;
use App\Models\Submission;
use App\Models\User;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Helpers\ResponseHelpers;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SplFileObject;

class SubmissionService implements SubmissionServiceInterface
{
    private const MAX_IMPORT_ROWS = 1000;

    public function __construct(private SubmissionReviewer $reviewer) {}

    public function index(SubmissionQueryRequest $request)
    {
        $filters = $request->validated();

        $submissions = Submission::with('user')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['batch_id'] ?? null, fn ($query, $batch) => $query->where('batch_id', $batch))
            ->when(isset($filters['flagged']), fn ($query) => $request->boolean('flagged')
                ? $query->whereNotNull('flags')
                : $query->clean())
            ->orderByDesc('id')
            ->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);

        return ResponseHelpers::ConvertToPagedJsonResponseWrapper(
            SubmissionResource::collection($submissions->items()),
            'Submissions retrieved successfully',
            200,
            $submissions
        );
    }

    public function store(StoreSubmissionRequest $request)
    {
        $data = $request->validated();
        $user = $request->user('sanctum');

        $submission = Submission::create([
            'kind' => $data['kind'],
            'status' => $user ? SubmissionStatus::PENDING : SubmissionStatus::UNVERIFIED,
            'institution_id' => $data['kind'] === SubmissionKind::UPDATE->value ? $request->target()->id : null,
            'payload' => $data['data'],
            'dedupe_key' => SubmissionChecker::dedupeKey($data['data']),
            'source_url' => $data['source_url'] ?? null,
            'user_id' => $user?->id,
            'submitter_email' => isset($data['email']) ? Str::lower($data['email']) : null,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ]);

        $user
            ? CheckSubmission::dispatch($submission)
            : Mail::to($submission->submitter_email)->queue(new ConfirmSubmission($submission));

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            $this->publicStatus($submission),
            $user ? 'Submission received' : 'Submission received. Confirm it using the link sent to your email',
            202
        );
    }

    public function status(Submission $submission)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            $this->publicStatus($submission),
            'Submission retrieved successfully',
            200
        );
    }

    public function show(Submission $submission)
    {
        return $this->reviewedResponse($submission, 'Submission retrieved successfully');
    }

    public function confirm(Submission $submission): bool
    {
        // The condition makes a repeated click harmless.
        $confirmed = Submission::whereKey($submission->id)
            ->where('status', SubmissionStatus::UNVERIFIED)
            ->update(['status' => SubmissionStatus::PENDING]);

        if ($confirmed) {
            CheckSubmission::dispatch($submission->refresh());
        }

        return (bool) $confirmed;
    }

    /**
     * Valid rows are queued for review; the others are reported by line number.
     */
    public function import(ImportSubmissionsRequest $request)
    {
        $file = new SplFileObject($request->file('file')->getRealPath());
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::READ_AHEAD | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl(',', '"', '');

        $header = null;
        $rows = [];

        foreach ($file as $line => $cells) {
            if ($header === null) {
                $header = array_map(fn ($cell) => trim((string) $cell, " \t\u{FEFF}"), $cells);

                if (! in_array('name', $header, true) || ! in_array('location.country', $header, true)) {
                    throw ValidationException::withMessages([
                        'file' => 'The first row must name the columns, including name and location.country.',
                    ]);
                }

                continue;
            }

            $rows[$line + 1] = $cells;

            if (count($rows) > self::MAX_IMPORT_ROWS) {
                throw ValidationException::withMessages(['file' => 'The file may have at most '.self::MAX_IMPORT_ROWS.' rows.']);
            }
        }

        $batchId = (string) Str::ulid();
        $errors = [];
        $accepted = 0;

        foreach ($rows as $line => $cells) {
            if (count($cells) !== count($header)) {
                $errors[] = ['line' => $line, 'errors' => ['row' => ['The number of columns does not match the first row.']]];

                continue;
            }

            $row = array_filter(array_combine($header, array_map('trim', $cells)), fn ($cell) => $cell !== '');
            $validator = Validator::make(
                Arr::undot($row),
                Arr::except(InstitutionRules::submission(), ['programs']) + ['source_url' => ['nullable', 'url:http,https', 'max:255']]
            );

            if ($validator->fails()) {
                $errors[] = ['line' => $line, 'errors' => $validator->errors()->toArray()];

                continue;
            }

            $payload = Arr::except($validator->validated(), ['source_url']);

            CheckSubmission::dispatch(Submission::create([
                'kind' => SubmissionKind::CREATE,
                'status' => SubmissionStatus::PENDING,
                'payload' => $payload,
                'dedupe_key' => SubmissionChecker::dedupeKey($payload),
                'source_url' => $row['source_url'] ?? null,
                'user_id' => $request->user()->id,
                'batch_id' => $batchId,
            ]));
            $accepted++;
        }

        if ($accepted === 0) {
            throw ValidationException::withMessages(['file' => array_map(
                fn ($error) => "Line {$error['line']}: ".implode(' ', array_merge(...array_values($error['errors']))),
                array_slice($errors, 0, 100)
            ) ?: ['The file has no rows.']]);
        }

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ['batch_id' => $batchId, 'accepted' => $accepted, 'rejected' => $errors],
            "{$accepted} rows accepted",
            202
        );
    }

    public function review(Submission $submission, string $action, User $reviewer, ?string $reason = null)
    {
        $submission = match ($action) {
            'approve' => $this->reviewer->approve($submission, $reviewer),
            'reject' => $this->reviewer->reject($submission, $reviewer, $reason),
            'revert' => $this->reviewer->revert($submission, $reviewer),
        };

        return $this->reviewedResponse($submission, "Submission {$submission->status->value}");
    }

    public function bulkReview(BulkReviewRequest $request)
    {
        $data = $request->validated();
        $dryRun = $request->boolean('dry_run');

        return isset($data['batch_id'])
            ? $this->reviewBatch($data['batch_id'], $data['action'], $request->user(), $data['reason'] ?? null, $dryRun)
            : $this->reviewList($data, $request->user(), $dryRun);
    }

    public function batch(string $batchId)
    {
        $this->ensureBatchExists($batchId);

        $counts = Submission::where('batch_id', $batchId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return ResponseHelpers::ConvertToJsonResponseWrapper([
            'batch_id' => $batchId,
            'counts' => $counts,
            'flagged' => Submission::where('batch_id', $batchId)
                ->where('status', SubmissionStatus::PENDING)->whereNotNull('flags')->count(),
            'failed' => Submission::where('batch_id', $batchId)->whereNotNull('last_error')
                ->orderBy('id')->limit(100)->get(['reference', 'last_error']),
        ], 'Batch retrieved successfully', 200);
    }

    public function revertBatch(string $batchId, User $reviewer)
    {
        $this->ensureBatchExists($batchId);

        return $this->queueBatch($batchId, 'revert', $reviewer);
    }

    private function reviewBatch(string $batchId, string $action, User $reviewer, ?string $reason, bool $dryRun)
    {
        $this->ensureBatchExists($batchId);

        if (! $dryRun) {
            return $this->queueBatch($batchId, $action, $reviewer, $reason);
        }

        $matching = ProcessSubmissionBatch::targets($batchId, $action)->count();
        $pending = Submission::where('batch_id', $batchId)->where('status', SubmissionStatus::PENDING)->count();

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ['would_process' => $matching, 'would_skip' => $pending - $matching],
            'Dry run: nothing was changed',
            200
        );
    }

    private function queueBatch(string $batchId, string $action, User $reviewer, ?string $reason = null)
    {
        ProcessSubmissionBatch::dispatch($batchId, $action, $reviewer, $reason);

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ['batch_id' => $batchId, 'progress_url' => route('submissions.batch', $batchId)],
            'The batch is being processed',
            202
        );
    }

    private function reviewList(array $data, User $reviewer, bool $dryRun)
    {
        $submissions = Submission::whereIn('reference', $data['references'])->get()
            ->keyBy(fn (Submission $submission) => Str::lower($submission->reference));

        $results = array_map(function (string $reference) use ($submissions, $data, $reviewer, $dryRun) {
            $submission = $submissions->get(Str::lower($reference));

            if ($submission === null) {
                return ['reference' => $reference, 'outcome' => 'failed', 'reason' => 'Submission not found'];
            }

            if ($submission->status !== SubmissionStatus::PENDING) {
                return ['reference' => $reference, 'outcome' => 'skipped', 'reason' => "Already {$submission->status->value}"];
            }

            if ($data['action'] === 'reject') {
                return $this->reviewer->attempt($submission, $dryRun ? 'would_reject' : 'rejected', fn () => $dryRun
                    ?: $this->reviewer->reject($submission, $reviewer, $data['reason']));
            }

            if ($submission->needsAttention() && ! ($data['include_flagged'] ?? false)) {
                return [
                    'reference' => $reference,
                    'outcome' => 'skipped',
                    'reason' => $submission->flags ? 'Flagged: '.implode(', ', $submission->flags) : 'Not checked yet',
                ];
            }

            return $this->reviewer->attempt($submission, $dryRun ? 'would_approve' : 'approved', fn () => $dryRun
                ? $this->reviewer->validate($submission)
                : $this->reviewer->approve($submission, $reviewer));
        }, $data['references']);

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ['summary' => array_count_values(array_column($results, 'outcome')), 'results' => $results],
            $dryRun ? 'Dry run: nothing was changed' : 'Review finished',
            200
        );
    }

    private function ensureBatchExists(string $batchId): void
    {
        Submission::where('batch_id', $batchId)->firstOrFail();
    }

    private function reviewedResponse(Submission $submission, string $message)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new SubmissionResource($submission->loadMissing('user')),
            $message,
            200
        );
    }

    /**
     * Safe for anyone who has the reference: no email and no submitted data.
     */
    private function publicStatus(Submission $submission): array
    {
        return [
            'reference' => $submission->reference,
            'kind' => $submission->kind,
            'status' => $submission->status,
            'rejection_reason' => $submission->rejection_reason,
        ];
    }
}
