<?php

namespace App\Models;

use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    use HasUlids;

    // Never filled from request input directly.
    protected $guarded = [];

    protected $casts = [
        'kind' => SubmissionKind::class,
        'status' => SubmissionStatus::class,
        'payload' => 'array',
        'original_payload' => 'array',
        'flags' => 'array',
        'licence_accepted_at' => 'datetime',
        'checked_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['reference'];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The sender, if it was staff.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function senderEmail(): ?string
    {
        return $this->admin->email ?? $this->user->email ?? $this->submitter_email;
    }

    /**
     * Flagged, or not checked yet: not safe to approve without a closer look.
     */
    public function needsAttention(): bool
    {
        return $this->checked_at === null || ! empty($this->flags);
    }

    public function scopeClean(Builder $query): void
    {
        $query->whereNotNull('checked_at')->whereNull('flags');
    }
}
