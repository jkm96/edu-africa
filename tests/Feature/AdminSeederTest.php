<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Utils\Enums\AdminRole;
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

        $user = Admin::sole();
        $this->assertSame(AdminRole::ADMIN, $user->role);
        Notification::assertNothingSent();

        $this->post('/admin/login', ['email' => 'root@example.org', 'password' => 'a-long-password-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user, 'admin');
        $this->get('/admin')->assertRedirect(route('admin.two-factor'));
    }

    public function test_running_it_again_keeps_a_changed_password(): void
    {
        config(['app.admin' => ['email' => 'root@example.org', 'password' => 'a-long-password-1']]);
        $this->seed(AdminSeeder::class);
        $hash = Admin::sole()->password;

        config(['app.admin.password' => 'another-password-2']);
        $this->seed(AdminSeeder::class);
        $this->assertSame($hash, Admin::sole()->password);
    }

    public function test_a_contributor_with_the_same_address_stays_separate(): void
    {
        $user = $this->accountWithRole(UserRole::CONTRIBUTOR);
        config(['app.admin' => ['email' => $user->email, 'password' => 'a-long-password-1']]);
        $this->seed(AdminSeeder::class);

        $this->assertSame(UserRole::CONTRIBUTOR, $user->refresh()->role);
        $this->assertSame($user->email, Admin::sole()->email);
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

        $this->assertDatabaseCount('admins', 0);
    }
}
