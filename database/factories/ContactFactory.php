<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Institution;
use App\Utils\Enums\ContactType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory(),
            'type' => ContactType::EMAIL,
            'label' => 'Admissions',
            'value' => fake()->safeEmail(),
        ];
    }
}
