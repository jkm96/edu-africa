<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'country' => fake()->randomElement(['Kenya', 'Ghana', 'Nigeria', 'Uganda', 'Morocco']),
            'region' => fake()->city(),
            'city' => fake()->city(),
            'postal_code' => fake()->postcode(),
            'latitude' => fake()->latitude(-34, 37),
            'longitude' => fake()->longitude(-17, 51),
            'timezone' => 'Africa/Nairobi',
        ];
    }
}
