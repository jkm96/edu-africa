<?php

namespace App\Services\Submission;

use App\Exceptions\ApiException;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Program;
use App\Models\Revision;
use App\Models\Submission;
use App\Models\User;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Rules\InstitutionRules;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The only way for submitted data to reach, or leave, the live tables.
 */
class SubmissionReviewer
{
    public function __construct(private SubmissionChecker $checker) {}

    public function approve(Submission $submission, ?User $reviewer): Submission
    {
        return $this->transition($submission, SubmissionStatus::PENDING, $reviewer, function (Submission $submission) {
            $data = $this->validate($submission);

            $institution = $submission->kind === SubmissionKind::CREATE
                ? $this->createInstitution($data + ['source_url' => $submission->source_url])
                : $this->updateInstitution($submission, $data);

            $submission->institution_id = $institution->id;
            $submission->status = SubmissionStatus::APPROVED;
        });
    }

    public function reject(Submission $submission, ?User $reviewer, string $reason): Submission
    {
        return $this->transition($submission, SubmissionStatus::PENDING, $reviewer, function (Submission $submission) use ($reason) {
            $submission->status = SubmissionStatus::REJECTED;
            $submission->rejection_reason = $reason;
        });
    }

    public function revert(Submission $submission, ?User $reviewer): Submission
    {
        return $this->transition($submission, SubmissionStatus::APPROVED, $reviewer, function (Submission $submission) {
            $submission->kind === SubmissionKind::CREATE
                ? $this->revertCreate($submission)
                : $this->revertUpdate($submission);

            $submission->status = SubmissionStatus::REVERTED;
        });
    }

    /**
     * Fix a waiting submission before approval. The first version is kept, and the checks run again.
     */
    public function correct(Submission $submission, array $payload, ?string $sourceUrl): Submission
    {
        return DB::transaction(function () use ($submission, $payload, $sourceUrl) {
            $locked = Submission::lockForUpdate()->findOrFail($submission->id);

            if ($locked->status !== SubmissionStatus::PENDING) {
                throw ApiException::conflict("Submission is {$locked->status->value}, not pending");
            }

            $locked->original_payload ??= $locked->payload;
            $locked->payload = $payload;
            $locked->source_url = $sourceUrl;
            $locked->dedupe_key = SubmissionChecker::dedupeKey($payload);
            $locked->last_error = null;
            $this->validate($locked);
            $locked->flags = $this->checker->flags($locked) ?: null;
            $locked->checked_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * Check the stored data against today's rules and today's records.
     *
     * @throws ValidationException|ApiException
     */
    public function validate(Submission $submission): array
    {
        $isUpdate = $submission->kind === SubmissionKind::UPDATE;

        if ($isUpdate && ($submission->institution === null || $submission->institution->trashed())) {
            throw ApiException::conflict('The institution no longer exists');
        }

        return Validator::make(
            $submission->payload,
            InstitutionRules::submission($isUpdate, $isUpdate ? $submission->institution_id : null)
        )->validate();
    }

    /**
     * Run an action for one item of a bulk review, turning failures into a result.
     *
     * @return array{reference: string, outcome: string, reason: ?string}
     */
    public function attempt(Submission $submission, string $outcome, Closure $action): array
    {
        try {
            $action();

            return ['reference' => $submission->reference, 'outcome' => $outcome, 'reason' => null];
        } catch (ValidationException|ApiException $e) {
            $reason = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $reason = 'Unexpected error';
        }

        return ['reference' => $submission->reference, 'outcome' => 'failed', 'reason' => $reason];
    }

    private function transition(Submission $submission, SubmissionStatus $from, ?User $reviewer, Closure $action): Submission
    {
        return DB::transaction(function () use ($submission, $from, $reviewer, $action) {
            // The lock stops two reviewers from processing the same submission.
            $locked = Submission::lockForUpdate()->findOrFail($submission->id);

            if ($locked->status !== $from) {
                throw ApiException::conflict("Submission is {$locked->status->value}, not {$from->value}");
            }

            Context::scope(
                fn () => $action($locked),
                hidden: ['submission_id' => $locked->id, 'reviewer_id' => $reviewer?->id]
            );

            $locked->reviewed_by = $reviewer?->id;
            $locked->reviewed_at = now();
            $locked->last_error = null;
            $locked->save();

            return $locked;
        });
    }

    private function createInstitution(array $data): Institution
    {
        $institution = Institution::create(
            Arr::except($data, ['location', 'programs']) + ['location_id' => Location::match($data['location'])->id]
        );
        $institution->programs()->createMany($data['programs'] ?? []);

        return $institution;
    }

    private function updateInstitution(Submission $submission, array $data): Institution
    {
        $changes = Arr::except($data, ['location']);

        if (isset($data['location'])) {
            $changes['location_id'] = Location::match($data['location'])->id;
        }

        $institution = $submission->institution ?? throw ApiException::conflict('The institution no longer exists');
        $institution->update($changes);

        return $institution;
    }

    private function revertCreate(Submission $submission): void
    {
        $institution = $submission->institution ?? throw ApiException::conflict('The institution no longer exists');

        $changedSince = Revision::where(fn ($query) => $query
            ->where(fn ($q) => $q->whereMorphedTo('revisionable', $institution))
            ->orWhere(fn ($q) => $q
                ->where('revisionable_type', (new Program)->getMorphClass())
                ->whereIn('revisionable_id', $institution->programs()->withTrashed()->select('id'))))
            ->where(fn ($query) => $query
                ->whereNull('submission_id')
                ->orWhere('submission_id', '!=', $submission->id))
            ->exists();

        if ($changedSince) {
            throw ApiException::conflict('The institution was changed after approval; edit or delete it by hand');
        }

        // Removed for good so that a corrected import can reuse the name. The change log keeps a copy.
        $institution->forceDelete();
    }

    private function revertUpdate(Submission $submission): void
    {
        $institution = $submission->institution;

        if ($institution === null || $institution->trashed()) {
            throw ApiException::conflict('The institution no longer exists');
        }

        $revision = Revision::whereMorphedTo('revisionable', $institution)
            ->where('submission_id', $submission->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();

        // Approving values identical to the current ones changes nothing, so there is nothing to undo.
        if ($revision === null) {
            return;
        }

        foreach ($revision->after as $field => $value) {
            if ((string) $institution->getRawOriginal($field) !== (string) $value) {
                throw ApiException::conflict("The field {$field} was changed after approval; edit it by hand");
            }
        }

        $institution->update($revision->before);
    }
}
