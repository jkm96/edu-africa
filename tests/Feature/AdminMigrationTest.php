<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AdminMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private function rollBack(): void
    {
        $steps = DB::table('migrations')->where('migration', '>=', '2026_12_25_000006')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
    }

    /**
     * @return array<string, int>
     */
    private function oldAccounts(): array
    {
        $ids = [];
        foreach (['contributor', 'moderator', 'partner', 'admin'] as $role) {
            $isStaff = in_array($role, ['moderator', 'admin'], true);
            $ids[$role] = DB::table('users')->insertGetId([
                'name' => $role, 'email' => "$role@example.org", 'role' => $role, 'password' => Hash::make('password'),
                'two_factor_secret' => $isStaff ? encrypt('JBSWY3DPEHPK3PXP') : null,
                'two_factor_confirmed_at' => $isStaff ? now() : null,
                'password_set_at' => $isStaff ? now() : null, 'session_version' => 3,
            ]);
            DB::table('personal_access_tokens')->insert([
                'tokenable_type' => User::class, 'tokenable_id' => $ids[$role], 'name' => 'old',
                'token' => hash('sha256', "secret-$role"), 'abilities' => '["*"]', 'created_at' => now(),
            ]);
        }

        return $ids;
    }

    private function submission(string $reference, ?int $sender, ?int $reviewer): int
    {
        return DB::table('submissions')->insertGetId([
            'reference' => str_pad($reference, 26, '0'), 'kind' => 'create', 'status' => 'approved', 'payload' => '{}',
            'user_id' => $sender, 'reviewed_by' => $reviewer,
        ]);
    }

    private function revision(?int $user, int $submission): int
    {
        return DB::table('revisions')->insertGetId([
            'revisionable_type' => 'x', 'revisionable_id' => 1, 'action' => 'created', 'user_id' => $user, 'submission_id' => $submission,
        ]);
    }

    public function test_staff_move_to_admins_and_back_with_everything_they_own(): void
    {
        $this->rollBack();
        $ids = $this->oldAccounts();
        $sent = $this->submission('a', $ids['contributor'], $ids['moderator']);
        $import = $this->submission('b', $ids['admin'], null);
        // Reviewed by someone who is no longer staff.
        $orphan = $this->submission('c', $ids['partner'], $ids['partner']);
        $byStaff = $this->revision($ids['moderator'], $sent);
        $byPartner = $this->revision($ids['partner'], $import);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame(['contributor', 'partner'], DB::table('users')->orderBy('id')->pluck('role')->all());
        $this->assertSame([$ids['moderator'] => 'moderator', $ids['admin'] => 'admin'], DB::table('admins')->orderBy('id')->pluck('role', 'id')->all());
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_secret'));

        $row = fn (string $table, int $id, string ...$columns) => array_values((array) DB::table($table)->where('id', $id)->first($columns));
        $this->assertSame([$ids['contributor'], null, $ids['moderator']], $row('submissions', $sent, 'user_id', 'admin_id', 'reviewed_by'));
        $this->assertSame([null, $ids['admin'], null], $row('submissions', $import, 'user_id', 'admin_id', 'reviewed_by'));
        $this->assertSame([$ids['partner'], null, null], $row('submissions', $orphan, 'user_id', 'admin_id', 'reviewed_by'));
        $this->assertSame([null, $ids['moderator'], $sent], $row('revisions', $byStaff, 'user_id', 'admin_id', 'submission_id'));
        $this->assertSame([$ids['partner'], null, $import], $row('revisions', $byPartner, 'user_id', 'admin_id', 'submission_id'));

        // The same password and two-factor app, and the same tokens.
        $this->post('/admin/login', ['email' => 'moderator@example.org', 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->assertSame('JBSWY3DPEHPK3PXP', decrypt(Admin::find($ids['moderator'])->two_factor_secret));
        $this->tokenWorks('moderator', 200);
        $this->tokenWorks('partner', 403);

        // New accounts on both sides, so that the old ids cannot simply be used again.
        $newUser = User::factory()->create();
        $newAdmin = Admin::factory()->create();
        DB::table('submissions')->where('id', $orphan)->update(['reviewed_by' => $newAdmin->id]);

        $this->rollBack();

        $id = fn (string $email) => DB::table('users')->where('email', $email)->value('id');
        $this->assertFalse(Schema::hasTable('admins'));
        $this->assertSame(6, DB::table('users')->count());
        $this->assertSame($newUser->id, $id($newUser->email));
        $this->assertSame([$ids['contributor'], $id('moderator@example.org')], $row('submissions', $sent, 'user_id', 'reviewed_by'));
        $this->assertSame([$id('admin@example.org'), null], $row('submissions', $import, 'user_id', 'reviewed_by'));
        $this->assertSame([$ids['partner'], $id($newAdmin->email)], $row('submissions', $orphan, 'user_id', 'reviewed_by'));
        $this->assertSame([$id('moderator@example.org'), $sent], $row('revisions', $byStaff, 'user_id', 'submission_id'));
        $token = DB::table('personal_access_tokens')->where('token', hash('sha256', 'secret-admin'))->first();
        $this->assertSame([User::class, $id('admin@example.org')], [$token->tokenable_type, $token->tokenable_id]);

        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame(3, DB::table('admins')->count());
    }

    public function test_going_back_stops_when_an_address_has_two_accounts(): void
    {
        $admin = Admin::factory()->create();
        User::factory()->create(['email' => $admin->email]);

        try {
            $this->rollBack();
            $this->fail('The rollback merged two accounts.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($admin->email, $e->getMessage());
        }

        $this->assertTrue(Schema::hasTable('admins'));
        $this->assertDatabaseCount('admins', 1);
        User::query()->delete();
    }

    private function tokenWorks(string $role, int $status): void
    {
        $this->app['auth']->forgetGuards();
        $id = DB::table('personal_access_tokens')->where('token', hash('sha256', "secret-$role"))->value('id');
        $this->withToken("$id|secret-$role")->getJson('/api/v1/admin/submissions')->assertStatus($status);
    }
}
