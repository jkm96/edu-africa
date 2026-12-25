<?php

namespace App\Utils\Traits;

use App\Models\Admin;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

/**
 * Keeps a change log, so that vandalism and bad imports can be undone.
 */
trait RecordsRevisions
{
    public static function bootRecordsRevisions(): void
    {
        static::created(fn ($model) => $model->recordRevision('created', null, $model->getAttributes()));

        static::updated(function ($model) {
            $after = Arr::except($model->getChanges(), ['updated_at', 'deleted_at']);

            if ($after !== []) {
                $before = array_intersect_key($model->getRawOriginal(), $after);
                $model->recordRevision('updated', $before, $after);
            }
        });

        static::deleted(fn ($model) => $model->recordRevision('deleted', $model->getRawOriginal(), null));
        static::restored(fn ($model) => $model->recordRevision('restored', null, $model->getAttributes()));
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(Revision::class, 'revisionable');
    }

    private function recordRevision(string $action, ?array $before, ?array $after): void
    {
        $account = Auth::user();
        $reviewerId = Context::getHidden('reviewer_id');

        $this->revisions()->create([
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'user_id' => $reviewerId === null && $account instanceof User ? $account->id : null,
            'admin_id' => $reviewerId ?? ($account instanceof Admin ? $account->id : null),
            'submission_id' => Context::getHidden('submission_id'),
        ]);
    }
}
