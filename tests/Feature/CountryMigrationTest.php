<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CountryMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_country_names_become_codes_and_unknown_names_are_kept(): void
    {
        $steps = DB::table('migrations')->where('migration', '>=', '2026_12_25_000003')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();

        foreach (['Kenya', 'kenya', 'Ivory Coast', 'GH', 'Atlantis'] as $country) {
            DB::table('locations')->insert(['country' => $country]);
        }

        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame(['KE', 'KE', 'CI', 'GH', 'Atlantis'], DB::table('locations')->orderBy('id')->pluck('country')->all());

        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
        $this->assertSame('Kenya', DB::table('locations')->orderBy('id')->value('country'));
        $this->artisan('migrate')->assertSuccessful();
    }
}
