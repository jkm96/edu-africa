<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @return HasMany<Institution, $this>
     */
    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }
}
