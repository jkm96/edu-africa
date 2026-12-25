<?php

namespace App\Models;

use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use App\Utils\Traits\RecordsRevisions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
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
    ];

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
}
