<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_region_and_city_are_optional(): void
    {
        $this->postJson('/api/locations', ['country' => 'Kenya'])
            ->assertCreated()
            ->assertJsonPath('succeeded', true);
    }

    public function test_it_shows_and_updates_a_location(): void
    {
        $location = Location::factory()->create();

        $this->getJson("/api/locations/{$location->id}")->assertOk()->assertJsonPath('data.id', $location->id);
        $this->patchJson("/api/locations/{$location->id}", ['city' => 'Kisumu'])
            ->assertOk()
            ->assertJsonPath('data.city', 'Kisumu');
        $this->getJson('/api/locations/999')->assertNotFound()->assertJsonPath('message', 'Location not found');
    }

    public function test_it_only_deletes_unused_locations(): void
    {
        $used = Institution::factory()->create()->location_id;
        $unused = Location::factory()->create()->id;

        $this->deleteJson("/api/locations/{$used}")->assertStatus(409);
        $this->deleteJson("/api/locations/{$unused}")->assertOk();

        $this->assertDatabaseHas('locations', ['id' => $used]);
        $this->assertDatabaseMissing('locations', ['id' => $unused]);
    }

    public function test_the_list_is_paginated(): void
    {
        Location::factory()->count(12)->create();

        $this->getJson('/api/locations')
            ->assertOk()
            ->assertJsonCount(10, 'data.data')
            ->assertJsonPath('data.paging_meta_data.total_count', 12);
    }

    public function test_server_errors_do_not_leak_details(): void
    {
        Route::middleware('api')->get('/api/boom', fn () => throw new RuntimeException('secret SQL'));

        $this->getJson('/api/boom')->assertStatus(500)->assertDontSee('secret SQL');
    }
}
