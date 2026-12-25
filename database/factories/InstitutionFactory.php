<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\Location;
use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' University',
            'type' => InstitutionType::UNIVERSITY,
            'accreditation_status' => AccreditationStatus::ACCREDITED,
            'ownership_type' => OwnershipType::PUBLIC,
            'founded_year' => fake()->numberBetween(1901, 2020),
            'website_url' => 'https://'.fake()->unique()->domainName(),
            'email' => fake()->safeEmail(),
            'phone' => '+254700000000',
            'location_id' => Location::factory(),
        ];
    }
}
