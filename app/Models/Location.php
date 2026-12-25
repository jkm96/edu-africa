<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'country',
        'region',
        'city',
        'postal_code',
        'latitude',
        'longitude',
        'timezone',
    ];

    // The location is part of the institution's data, so clients that use updated_since need to see changes.
    protected $touches = ['institutions'];

    /**
     * Reuse a location only when everything that identifies the place matches.
     */
    public static function match(array $data): self
    {
        $identity = ['country', 'region', 'city', 'postal_code', 'latitude', 'longitude'];

        return static::firstOrCreate(
            array_merge(array_fill_keys($identity, null), Arr::only($data, $identity)),
            Arr::except($data, $identity)
        );
    }

    /**
     * @return HasMany<Institution, $this>
     */
    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }
}
