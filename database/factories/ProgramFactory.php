<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\Program;
use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory(),
            'name' => 'BSc '.fake()->unique()->words(3, true),
            'level' => ProgramLevel::DEGREE,
            'mode' => ProgramMode::FULL_TIME,
            'duration' => '4 years',
            'tuition_fee' => 120000,
            'currency' => 'KES',
            'language_of_instruction' => 'English',
        ];
    }
}
