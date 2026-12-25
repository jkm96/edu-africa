<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\Location;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Sample data for local development. All institutions are fictional.
     */
    public function run(): void
    {
        $samples = [
            ['Sample University of Nairobi (fictional)', 'university', 'public', 'KE', 'Nairobi', 'stem', 'BSc Computer Science', 'degree'],
            ['Sample College of Accra (fictional)', 'college', 'private', 'GH', 'Accra', 'business', 'Diploma in Accounting', 'diploma'],
            ['Sample Trade School of Kigali (fictional)', 'vocational', 'ngo', 'RW', 'Kigali', 'trades', 'Certificate in Carpentry', 'certificate'],
        ];

        foreach ($samples as [$name, $type, $ownership, $country, $city, $tag, $program, $level]) {
            $institution = Institution::firstOrCreate(['name' => $name], [
                'type' => $type,
                'ownership_type' => $ownership,
                'accreditation_status' => 'unknown',
                'location_id' => Location::firstOrCreate(['country' => $country, 'city' => $city])->id,
            ]);

            $institution->tags()->syncWithoutDetaching(Tag::firstOrCreate(['slug' => $tag], ['name' => ucfirst($tag)]));
            $institution->programs()->firstOrCreate(['name' => $program], ['level' => $level]);
        }
    }
}
