<?php

namespace App\Models;

use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use App\Utils\Traits\RecordsRevisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Institution extends Model
{
    use HasFactory, RecordsRevisions, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'accreditation_status',
        'ownership_type',
        'accreditation_body',
        'accreditation_expires_on',
        'source_url',
        'last_verified_on',
        'founded_year',
        'website_url',
        'email',
        'phone',
        'logo_url',
        'location_id',
    ];

    protected static function booted()
    {
        static::creating(function ($institution) {
            if (empty($institution->slug)) {
                $institution->slug = Str::slug($institution->name.'-'.uniqid());
            }
        });
    }

    protected $casts = [
        'type' => InstitutionType::class,
        'accreditation_status' => AccreditationStatus::class,
        'ownership_type' => OwnershipType::class,
        'deactivated_at' => 'datetime',
    ];

    /**
     * What the public may see. Every public read needs this; staff also work with deactivated institutions.
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('deactivated_at'));
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<Program, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Create an institution together with its location and programs. Call it inside a transaction.
     */
    public static function createComplete(array $data): self
    {
        $institution = static::create(
            Arr::except($data, ['location', 'programs']) + ['location_id' => Location::match($data['location'])->id]
        );
        $institution->programs()->createMany($data['programs'] ?? []);

        return $institution;
    }

    public static function findByIdOrSlug(int|string $key): ?self
    {
        return ctype_digit((string) $key)
            ? static::find((int) $key)
            : static::where('slug', $key)->first();
    }

    public static function findByIdOrSlugOrFail(int|string $key): self
    {
        return static::findByIdOrSlug($key)
            ?? throw (new ModelNotFoundException)->setModel(static::class, [$key]);
    }

    /**
     * For public reads.
     */
    public static function findActiveOrFail(int|string $key): self
    {
        $institution = static::findByIdOrSlugOrFail($key);

        return $institution->isActive() ? $institution : throw (new ModelNotFoundException)->setModel(static::class, [$key]);
    }
}
