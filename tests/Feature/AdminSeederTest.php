<?php

namespace Tests\Feature;

use App\Models\User;
use App\Utils\Enums\UserRole;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_can_sign_in_without_an_invitation(): void
    {
        Notification::fake();
        config(['app.admin' => ['email' => 'Root@example.org', 'password' => 'a-long-password-1']]);
        $this->seed(AdminSeeder::class);

        $user = User::sole();
        $this->assertSame(UserRole::ADMIN, $user->role);
        Notification::assertNothingSent();

        $this->post('/admin/login', ['email' => 'root@example.org', 'password' => 'a-long-password-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertRedirect(route('admin.two-factor'));
    }

    public function test_running_it_again_keeps_a_changed_password(): void
    {
        config(['app.admin' => ['email' => 'root@example.org', 'password' => 'a-long-password-1']]);
        $this->seed(AdminSeeder::class);
        $hash = User::sole()->password;

        config(['app.admin.password' => 'another-password-2']);
        $this->seed(AdminSeeder::class);
        $this->assertSame($hash, User::sole()->password);
    }

    public function test_an_existing_contributor_becomes_admin(): void
    {
        $user = $this->userWithRole(UserRole::CONTRIBUTOR);
        config(['app.admin' => ['email' => $user->email, 'password' => 'a-long-password-1']]);
        $this->seed(AdminSeeder::class);

        $this->assertSame(UserRole::ADMIN, $user->refresh()->role);
        $this->assertSame(1, $user->session_version);
    }

    public function test_missing_or_weak_settings_are_refused(): void
    {
        foreach ([[null, null], ['root@example.org', null], ['root@example.org', 'short1']] as [$email, $password]) {
            config(['app.admin' => ['email' => $email, 'password' => $password]]);

            try {
                $this->seed(AdminSeeder::class);
                $this->fail('The seeder accepted unsafe settings.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('ADMIN_PASSWORD', $e->getMessage());
            }
        }

        $this->assertDatabaseCount('users', 0);
    }
}
