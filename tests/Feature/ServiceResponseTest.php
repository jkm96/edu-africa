<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Program;
use App\Models\Submission;
use App\Services\Institution\InstitutionServiceInterface;
use App\Services\Location\LocationServiceInterface;
use App\Services\Program\ProgramServiceInterface;
use App\Services\Submission\SubmissionServiceInterface;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ServiceResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_expected_failures_keep_their_status_and_message(): void
    {
        $program = Program::factory()->create();

        $missing = app(InstitutionServiceInterface::class)->show('nowhere');
        $this->assertTrue($missing->failed());
        $this->assertSame([404, 'Institution not found'], [$missing->meta['status'], $missing->message]);

        $invalid = app(ProgramServiceInterface::class)->store([
            'institution_id' => $program->institution_id, 'name' => $program->name, 'level' => 'degree',
        ]);
        $this->assertSame(422, $invalid->meta['status']);
        $this->assertArrayHasKey('name', $invalid->errors);

        $conflict = app(LocationServiceInterface::class)->destroy($program->institution->location_id);
        $this->assertSame(409, $conflict->meta['status']);
    }

    public function test_a_success_uses_the_shared_json_format(): void
    {
        Institution::factory()->create();

        $this->getJson('/api/v1/institutions')
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'name']], 'errors', 'meta' => ['pagination' => ['total_count']]])
            ->assertJsonPath('success', true);
    }

    public function test_an_approval_that_breaks_halfway_changes_nothing_and_hides_the_cause(): void
    {
        $submission = Submission::create([
            'kind' => 'create',
            'status' => 'pending',
            'payload' => [
                'name' => 'Example College', 'type' => 'college', 'ownership_type' => 'public',
                'location' => ['country' => 'KE'], 'programs' => [['name' => 'BSc Physics', 'level' => 'degree']],
            ],
        ]);
        Program::creating(fn () => throw new RuntimeException('secret detail'));
        $moderator = $this->actingAsRole(AdminRole::MODERATOR);

        $result = app(SubmissionServiceInterface::class)->review($submission, 'approve', $moderator);
        $this->assertSame([500, 'Unable to review the submission'], [$result->meta['status'], $result->message]);

        $this->postJson("/api/v1/admin/submissions/{$submission->reference}/approve")
            ->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertDontSee('secret detail');

        $this->assertSame(SubmissionStatus::PENDING, $submission->refresh()->status);
        $this->assertDatabaseCount('institutions', 0);
        $this->assertDatabaseCount('locations', 0);
        $this->assertDatabaseCount('revisions', 0);
    }

    public function test_a_deleted_institution_still_protects_its_location(): void
    {
        $institution = Institution::factory()->create();
        $institution->delete();

        $this->assertTrue(app(LocationServiceInterface::class)->destroy($institution->location_id)->failed());
        $this->assertNotNull(Institution::withTrashed()->find($institution->id));
    }

    public function test_submissions_need_the_licence_and_record_it(): void
    {
        $this->actingAsRole(UserRole::CONTRIBUTOR);
        $body = ['kind' => 'create', 'data' => [
            'name' => 'Example College', 'type' => 'college', 'ownership_type' => 'public', 'location' => ['country' => 'KE'],
        ]];

        $this->postJson('/api/v1/submissions', $body)->assertStatus(422)->assertJsonStructure(['errors' => ['accept_licence']]);
        $this->postJson('/api/v1/submissions', $body + ['accept_licence' => true])->assertStatus(202);
        $this->assertNotNull(Submission::sole()->licence_accepted_at);
    }
}
