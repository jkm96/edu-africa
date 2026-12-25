<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Program;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsRole(UserRole::ADMIN);
    }

    public function test_it_creates_a_program_using_an_institution_slug(): void
    {
        $institution = Institution::factory()->create();

        $this->postJson('/api/v1/programs', [
            'institution_id' => $institution->slug,
            'name' => 'BSc Physics',
            'level' => 'degree',
        ])->assertCreated()->assertJsonPath('succeeded', true);
    }

    public function test_it_rejects_unknown_level_and_mode(): void
    {
        $this->postJson('/api/v1/programs', [
            'institution_id' => Institution::factory()->create()->id,
            'name' => 'BSc Physics',
            'level' => 'nonsense',
            'mode' => 'nonsense',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['level', 'mode']]]);
    }

    public function test_it_rejects_a_duplicate_name_in_the_same_institution(): void
    {
        $program = Program::factory()->create(['name' => 'BSc Physics']);

        $this->postJson('/api/v1/programs', [
            'institution_id' => $program->institution_id,
            'name' => 'bsc physics',
            'level' => 'degree',
        ])->assertStatus(422);
    }

    public function test_patch_accepts_partial_data(): void
    {
        $program = Program::factory()->create();

        $this->patchJson("/api/v1/programs/{$program->id}", ['duration' => '5 years'])
            ->assertOk()
            ->assertJsonPath('data.duration', '5 years')
            ->assertJsonPath('data.name', $program->name);
    }

    public function test_delete_returns_the_envelope(): void
    {
        $program = Program::factory()->create();

        $this->deleteJson("/api/v1/programs/{$program->id}")
            ->assertOk()
            ->assertJsonPath('succeeded', true);
    }

    public function test_a_missing_program_is_a_404(): void
    {
        $this->getJson('/api/v1/programs/999')->assertNotFound()->assertJsonPath('message', 'Program not found');
    }

    public function test_it_filters_programs(): void
    {
        $program = Program::factory()->create(['level' => 'masters']);
        Program::factory()->create(['level' => 'degree']);

        $this->getJson('/api/v1/programs?level=masters&institution='.$program->institution->slug)
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $program->id);
    }
}
