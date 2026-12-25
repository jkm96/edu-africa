<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Location;
use App\Models\Program;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InstitutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole(UserRole::ADMIN);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Example University',
            'type' => 'university',
            'ownership_type' => 'public',
            'accreditation_status' => 'accredited',
            'location_id' => Location::factory()->create()->id,
        ], $overrides);
    }

    public function test_it_creates_an_institution(): void
    {
        $this->postJson('/api/v1/institutions', $this->payload())
            ->assertCreated()
            ->assertJsonPath('succeeded', true)
            ->assertJsonPath('data.name', 'Example University');
    }

    #[DataProvider('invalidFields')]
    public function test_it_rejects_invalid_values(string $field, mixed $value): void
    {
        $this->postJson('/api/v1/institutions', $this->payload([$field => $value]))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => [$field]]]);
    }

    public static function invalidFields(): array
    {
        return [
            'unknown type' => ['type', 'nonsense'],
            'missing type' => ['type', null],
            'unknown ownership' => ['ownership_type', 'nonsense'],
            'missing ownership' => ['ownership_type', null],
            'unknown accreditation' => ['accreditation_status', 'nonsense'],
            'javascript url' => ['website_url', 'javascript://example.com/%0aalert(1)'],
            'year too early' => ['founded_year', 799],
        ];
    }

    public function test_it_rejects_a_duplicate_name(): void
    {
        Institution::factory()->create(['name' => 'Example University']);

        $this->postJson('/api/v1/institutions', $this->payload())
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['name']]]);
    }

    public function test_it_stores_institutions_founded_before_1901(): void
    {
        $this->postJson('/api/v1/institutions', $this->payload(['founded_year' => 859]))
            ->assertCreated()
            ->assertJsonPath('data.founded_year', 859);

        $this->assertDatabaseHas('institutions', ['founded_year' => 859]);
    }

    public function test_it_updates_without_a_location_and_keeps_the_slug(): void
    {
        $institution = Institution::factory()->create();

        $this->patchJson("/api/v1/institutions/{$institution->id}", ['name' => 'Renamed University'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed University')
            ->assertJsonPath('data.slug', $institution->slug);
    }

    public function test_it_can_be_updated_with_its_own_name(): void
    {
        $institution = Institution::factory()->create();

        $this->patchJson("/api/v1/institutions/{$institution->slug}", ['name' => $institution->name])->assertOk();
    }

    public function test_it_shows_an_institution_by_id_or_slug(): void
    {
        $institution = Institution::factory()->create();

        foreach ([$institution->id, $institution->slug] as $key) {
            $this->getJson("/api/v1/institutions/{$key}")
                ->assertOk()
                ->assertJsonPath('data.id', $institution->id)
                ->assertJsonPath('data.location.id', $institution->location_id);
        }
    }

    public function test_a_missing_institution_is_a_404_for_every_verb(): void
    {
        foreach (['getJson', 'patchJson', 'deleteJson'] as $method) {
            $this->{$method}('/api/v1/institutions/999')
                ->assertNotFound()
                ->assertJsonPath('message', 'Institution not found');
        }

        $this->getJson('/api/v1/institutions/999/programs')
            ->assertNotFound()
            ->assertJsonPath('message', 'Institution not found');
    }

    public function test_it_filters_by_type_and_location(): void
    {
        $kenya = Location::factory()->create(['country' => 'Kenya', 'region' => 'X', 'city' => 'Nairobi']);
        $ghana = Location::factory()->create(['country' => 'Ghana', 'region' => 'Y', 'city' => 'Accra']);
        $match = Institution::factory()->create(['type' => 'college', 'location_id' => $kenya->id]);
        Institution::factory()->create(['type' => 'university', 'location_id' => $kenya->id]);
        Institution::factory()->create(['type' => 'college', 'location_id' => $ghana->id]);

        $this->getJson('/api/v1/institutions?type=college&location=nairobi')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $match->id);
    }

    public function test_page_size_is_capped(): void
    {
        $this->getJson('/api/v1/institutions?page_size=101')->assertStatus(422);
        $this->getJson('/api/v1/institutions?page_size=100')->assertOk();
    }

    public function test_it_lists_programs_and_deletes(): void
    {
        $program = Program::factory()->create();

        $this->getJson("/api/v1/institutions/{$program->institution_id}/programs")
            ->assertOk()
            ->assertJsonPath('data.0.id', $program->id);

        $this->deleteJson("/api/v1/institutions/{$program->institution_id}")->assertOk();
        $this->getJson("/api/v1/institutions/{$program->institution_id}")->assertNotFound();
        $this->getJson("/api/v1/programs/{$program->id}")->assertNotFound();
    }
}
