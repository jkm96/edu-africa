<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Program;
use App\Models\User;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_write_except_submitting_needs_a_token(): void
    {
        $checked = 0;

        foreach (app('router')->getRoutes() as $route) {
            /** @var Route $route */
            $method = $route->methods()[0];

            if (! str_starts_with($route->uri(), 'api/v1') || $method === 'GET' || $route->uri() === 'api/v1/submissions') {
                continue;
            }

            $uri = '/'.str_replace('{batch}', '01jzzzzzzzzzzzzzzzzzzzzzzz', preg_replace('/\{(?!batch)\w+\}/', '1', $route->uri()));

            // With and without a JSON Accept header.
            $this->json($method, $uri)->assertUnauthorized();
            $this->call($method, $uri)->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
            $checked++;
        }

        $this->assertGreaterThanOrEqual(16, $checked);
    }

    public function test_reading_submissions_for_review_needs_a_moderator(): void
    {
        $this->getJson('/api/v1/admin/submissions')->assertUnauthorized();

        foreach ([UserRole::CONTRIBUTOR, UserRole::PARTNER] as $role) {
            $this->actingAsRole($role);
            $this->getJson('/api/v1/admin/submissions')->assertForbidden();
        }

        $this->actingAsRole(UserRole::MODERATOR);
        $this->getJson('/api/v1/admin/submissions')->assertOk();
    }

    public function test_only_admins_delete_and_partners_cannot_write_directly(): void
    {
        $institution = Institution::factory()->create();

        $this->actingAsRole(UserRole::PARTNER);
        $this->patchJson("/api/v1/institutions/{$institution->id}", ['phone' => '1'])->assertForbidden();

        $this->actingAsRole(UserRole::MODERATOR);
        $this->patchJson("/api/v1/institutions/{$institution->id}", ['phone' => '1'])->assertOk();
        $this->deleteJson("/api/v1/institutions/{$institution->id}")->assertForbidden();
    }

    public function test_an_admin_can_restore_a_deleted_institution_with_its_programs(): void
    {
        $program = Program::factory()->create();
        $this->actingAsRole(UserRole::ADMIN);

        $this->deleteJson("/api/v1/institutions/{$program->institution_id}")->assertOk();
        $this->getJson('/api/v1/programs')->assertJsonCount(0, 'data.data');

        $this->postJson("/api/v1/admin/institutions/{$program->institution_id}/restore")->assertOk();
        $this->getJson('/api/v1/programs')->assertJsonCount(1, 'data.data');
        $this->assertSame(
            ['created', 'deleted', 'restored'],
            $program->institution->revisions()->orderBy('id')->pluck('action')->all()
        );
    }

    public function test_a_real_token_works_and_is_limited_to_its_abilities(): void
    {
        $institution = Institution::factory()->create();
        $admin = $this->userWithRole(UserRole::ADMIN);
        $token = $admin->createToken('test', ['write'])->plainTextToken;

        $this->withToken($token)->patchJson("/api/v1/institutions/{$institution->id}", ['phone' => '1'])->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/institutions/{$institution->id}")->assertForbidden();
        $this->assertSame($admin->id, $institution->revisions()->where('action', 'updated')->sole()->user_id);
    }

    public function test_an_expired_token_is_refused(): void
    {
        $token = $this->userWithRole(UserRole::ADMIN)->createToken('test', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/locations', ['country' => 'KE'])->assertUnauthorized();
    }

    public function test_anonymous_reads_are_limited(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/submissions/unknown')->assertNotFound();
        }

        $this->getJson('/api/v1/submissions/unknown')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_tokens_are_issued_and_revoked_from_the_command_line(): void
    {
        $this->artisan('api:token', ['email' => 'Mod@example.org', '--role' => 'moderator'])->assertSuccessful();
        $this->artisan('api:token', ['email' => 'mod@example.org', '--abilities' => 'delete'])->assertFailed();

        $user = User::where('email', 'mod@example.org')->sole();
        $this->assertSame(UserRole::MODERATOR, $user->role);
        $this->assertSame(1, $user->tokens()->count());

        $this->artisan('api:revoke', ['email' => 'mod@example.org'])->assertSuccessful();
        $this->assertSame(0, $user->tokens()->count());
    }
}
