<?php

namespace App\Services\Submission;

use App\Exceptions\ApiException;
use App\Jobs\CheckSubmission;
use App\Mail\ConfirmSubmission;
use App\Models\Admin;
use App\Models\Institution;
use App\Models\Submission;
use App\Models\User;
use App\Support\BaseService;
use App\Support\HourlyLimit;
use App\Support\ServiceResponse;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SplFileObject;

/**
 * Takes in new submissions, from the API and from the submission panel.
 */
class SubmissionIntake extends BaseService
{
    public const MAX_IMPORT_ROWS = 1000;

    /**
     * Store one submission. The caller has validated $payload and the licence consent.
     *
     * data: Submission
     *
     * @param  Institution|null  $target  the institution to correct, or null for a new one
     * @param  User|Admin|null  $sender  without a sender, $email must be confirmed first
     */
    public function submit(
        array $payload,
        ?Institution $target,
        ?string $sourceUrl,
        User|Admin|null $sender,
        ?string $email,
        ?string $ip,
    ): ServiceResponse {
        return $this->execute(function () use ($payload, $target, $sourceUrl, $sender, $email, $ip) {
            if ($sender === null) {
                HourlyLimit::hit(['submit-ip:'.$ip => 5, 'submit-email:'.hash('sha256', Str::lower((string) $email)) => 5]);
            } elseif ($sender instanceof User) {
                HourlyLimit::hit(['submit-user:'.$sender->id => $sender->role->hourlySubmissions()]);
            }

            $submission = Submission::create([
                'kind' => $target ? SubmissionKind::UPDATE : SubmissionKind::CREATE,
                'status' => $sender ? SubmissionStatus::PENDING : SubmissionStatus::UNVERIFIED,
                'institution_id' => $target?->id,
                'payload' => $payload,
                'dedupe_key' => SubmissionChecker::dedupeKey($payload),
                'source_url' => $sourceUrl,
                ...$this->sentBy($sender),
                'submitter_email' => $sender || $email === null ? null : Str::lower($email),
                'ip_hash' => hash_hmac('sha256', (string) $ip, config('app.key')),
                'licence_accepted_at' => now(),
            ]);

            if ($sender) {
                CheckSubmission::dispatch($submission);

                return $this->success($submission, __('Submission received'));
            }

            $mail = new ConfirmSubmission($submission);
            Mail::to($submission->submitter_email)->queue($mail);

            // For testing without a queue worker. Never elsewhere: the link proves who owns the address.
            if (app()->isLocal()) {
                Log::info("Confirmation link for submission {$submission->reference}: {$mail->url()}");
            }

            return $this->success($submission, __('Submission received. Confirm it using the link sent to your email'));
        }, __('Unable to save the submission'));
    }

    /**
     * Mark the submitter's address as confirmed. data: bool, false if it already was
     */
    public function confirm(Submission $submission): ServiceResponse
    {
        return $this->execute(function () use ($submission) {
            // The condition makes a repeated click harmless.
            $confirmed = Submission::whereKey($submission->id)
                ->where('status', SubmissionStatus::UNVERIFIED)
                ->update(['status' => SubmissionStatus::PENDING]);

            if ($confirmed) {
                CheckSubmission::dispatch($submission->refresh());
            }

            return (bool) $confirmed;
        }, __('Unable to confirm the submission'));
    }

    /**
     * Take back a submission that nobody has reviewed yet.
     */
    public function withdraw(Submission $submission, User $user): ServiceResponse
    {
        return $this->execute(function () use ($submission, $user) {
            $withdrawn = Submission::whereKey($submission->id)
                ->where('user_id', $user->id)
                ->whereIn('status', [SubmissionStatus::UNVERIFIED, SubmissionStatus::PENDING])
                ->update(['status' => SubmissionStatus::WITHDRAWN]);

            if (! $withdrawn) {
                throw ApiException::conflict(__('This submission can no longer be withdrawn.'));
            }
        }, __('Unable to withdraw the submission'), __('Submission withdrawn'));
    }

    /**
     * Queue every valid row of a CSV file; the others are reported by line number.
     *
     * data: array{batch_id: string, accepted: int, rejected: list<array{line: int, errors: array}>}
     */
    public function import(string $path, User|Admin $sender): ServiceResponse
    {
        return $this->execute(function () use ($path, $sender) {
            [$header, $rows] = $this->readCsv($path);
            $batchId = (string) Str::ulid();
            $errors = [];
            $accepted = 0;

            foreach ($rows as $line => $cells) {
                if (count($cells) !== count($header)) {
                    $errors[] = ['line' => $line, 'errors' => ['row' => [__('The number of columns does not match the first row.')]]];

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
                    ...$this->sentBy($sender),
                    'batch_id' => $batchId,
                    'licence_accepted_at' => now(),
                ]));
                $accepted++;
            }

            if ($accepted === 0) {
                throw ValidationException::withMessages(['file' => array_map(
                    fn ($error) => __('Line :line', ['line' => $error['line']]).': '.implode(' ', array_merge(...array_values($error['errors']))),
                    array_slice($errors, 0, 100)
                ) ?: [__('The file has no rows.')]]);
            }

            return $this->success(
                ['batch_id' => $batchId, 'accepted' => $accepted, 'rejected' => $errors],
                trans_choice(':count row accepted|:count rows accepted', $accepted)
            );
        }, __('Unable to import the file'));
    }

    /**
     * @return array{user_id: int|null, admin_id: int|null}
     */
    private function sentBy(User|Admin|null $sender): array
    {
        return [
            'user_id' => $sender instanceof User ? $sender->id : null,
            'admin_id' => $sender instanceof Admin ? $sender->id : null,
        ];
    }

    /**
     * @return array{list<string>, array<int, list<string|null>>} the header, and the rows by line number
     */
    private function readCsv(string $path): array
    {
        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::READ_AHEAD | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl(',', '"', '');

        $header = null;
        $rows = [];

        foreach ($file as $line => $cells) {
            if ($header === null) {
                $header = array_map(fn ($cell) => trim((string) $cell, " \t\u{FEFF}"), $cells);

                continue;
            }

            $rows[$line + 1] = $cells;

            if (count($rows) > self::MAX_IMPORT_ROWS) {
                throw ValidationException::withMessages([
                    'file' => __('The file may have at most :max rows.', ['max' => self::MAX_IMPORT_ROWS]),
                ]);
            }
        }

        if ($header === null || array_diff(['name', 'location.country'], $header) !== []) {
            throw ValidationException::withMessages([
                'file' => __('The first row must name the columns, including name and location.country.'),
            ]);
        }

        return [$header, $rows];
    }
}
