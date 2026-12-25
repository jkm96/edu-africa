<?php

namespace App\Models;

use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use App\Utils\Traits\RecordsRevisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Program extends Model
{
    use HasFactory, RecordsRevisions, SoftDeletes;

    protected $fillable = [
        'institution_id',
        'name',
        'slug',
        'level',
        'mode',
        'duration',
        'faculty_or_school',
        'entry_requirements',
        'tuition_fee',
        'currency',
        'language_of_instruction',
    ];

    protected static function booted()
    {
        static::creating(function ($program) {
            if (empty($program->slug)) {
                $program->slug = Str::slug($program->name.'-'.uniqid());
            }
        });
    }

    /**
     * Programs of a deleted institution are hidden, and return if it is restored.
     */
    public function scopeVisible(Builder $query): void
    {
        $query->whereHas('institution');
    }

    protected $casts = [
        'level' => ProgramLevel::class,
        'mode' => ProgramMode::class,
    ];

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public static function findByIdOrSlug(int|string $key): ?self
    {
        return ctype_digit((string) $key)
            ? static::visible()->find((int) $key)
            : static::visible()->where('slug', $key)->first();
    }

    public static function findByIdOrSlugOrFail(int|string $key): self
    {
        return static::findByIdOrSlug($key)
            ?? throw (new ModelNotFoundException)->setModel(static::class, [$key]);
    }
}
