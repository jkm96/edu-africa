<?php

namespace App\Services\Account;

use App\Models\Admin;
use App\Models\Contact;
use App\Models\Institution;
use App\Models\Revision;
use App\Models\SignInLink;
use App\Models\Submission;
use App\Models\User;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Support\Facades\DB;

/**
 * Carries out the erasure that the privacy page promises to contributors. Staff accounts are left alone.
 */
class ErasureService extends BaseService
{
    /**
     * Published data stays, without the person. data: array{account: bool, deleted: int, detached: int}
     */
    public function erase(string $email): ServiceResponse
    {
        return $this->execute(fn () => DB::transaction(function () use ($email) {
            $user = User::where('email', $email)->first();
            $sent = fn () => Submission::where(fn ($query) => $query
                ->where('submitter_email', $email)
                ->when($user, fn ($query) => $query->orWhere('user_id', $user->id)));

            $deleted = $sent()->where('status', SubmissionStatus::UNVERIFIED)->delete();
            $detached = $sent()->update(['user_id' => null, 'submitter_email' => null, 'ip_hash' => null]);

            SignInLink::where('email', $email)->delete();
            $user?->tokens()->delete();
            $user?->delete();

            return ['account' => $user !== null, 'deleted' => $deleted, 'detached' => $detached];
        }), __('Unable to erase the data'), __('Personal data erased'));
    }

    /**
     * Where the address still appears and a person has to decide. data: list<string>
     */
    public function remaining(string $email): ServiceResponse
    {
        return $this->execute(function () use ($email) {
            $like = "%{$email}%";
            // MySQL compares JSON case-sensitively, hence lower().
            $json = fn (string $model, array $columns) => $model::where(function ($query) use ($columns, $like) {
                foreach ($columns as $column) {
                    $query->orWhereRaw("lower({$column}) like ?", [$like]);
                }
            });

            return array_keys(array_filter([
                __('a staff account') => Admin::where('email', $email)->exists(),
                __('institutions') => Institution::withTrashed()->where('email', $email)->exists(),
                __('institution contacts') => Contact::where('value', $email)->exists(),
                __('the contents of submissions') => $json(Submission::class, ['payload', 'original_payload'])->exists(),
                __('the edit history') => $json(Revision::class, ['`before`', '`after`'])->exists(),
                __('failed jobs (see queue:failed)') => DB::table('failed_jobs')->where('payload', 'like', $like)->exists(),
            ]));
        }, __('Unable to search for the address'));
    }
}
