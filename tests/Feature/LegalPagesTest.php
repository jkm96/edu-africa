<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SignInLink;
use App\Models\Submission;
use App\Models\User;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = ['legal.operator' => 'Jane Operator', 'legal.email' => 'privacy@example.org', 'legal.host' => 'Example Cloud (Germany)'];

    protected function setUp(): void
    {
        parent::setUp();
        // Whatever the developer's own .env says.
        config(array_map(fn () => null, self::SETTINGS));
    }

    private function submission(array $attributes): Submission
    {
        return Submission::create($attributes + ['kind' => 'create', 'status' => 'approved', 'payload' => ['name' => 'X'], 'ip_hash' => 'hash']);
    }

    public function test_the_pages_stay_hidden_until_every_setting_is_filled_in(): void
    {
        foreach ([null, ...array_keys(self::SETTINGS)] as $missing) {
            config($missing ? [$missing => ''] + self::SETTINGS : array_map(fn () => null, self::SETTINGS));

            $this->get('/privacy')->assertNotFound();
            $this->get('/terms')->assertNotFound();
            foreach (['/', '/contribute/sign-in', '/contribute/new'] as $page) {
                $this->get($page)->assertOk()->assertDontSee(route('privacy'))->assertDontSee(route('terms'));
            }
        }
    }

    public function test_the_pages_name_the_operator_and_are_linked(): void
    {
        config(self::SETTINGS);

        $this->get('/privacy')->assertOk()->assertSee(array_values(self::SETTINGS));
        $this->get('/terms')->assertOk()->assertSee(['Jane Operator', 'privacy@example.org', route('privacy')]);
        $this->get('/')->assertSee(route('privacy'))->assertSee(route('terms'));
        $this->get('/contribute/sign-in')->assertSee('How we use your email');

        $this->signIn(AdminRole::MODERATOR);
        $this->get('/privacy')->assertOk();
    }

    public function test_senders_accept_the_terms_with_the_licence(): void
    {
        $this->withViewErrors([]);
        $this->blade('<x-contribute.licence name="accept_licence" />')->assertSee('CC BY 4.0')->assertDontSee('terms of use');
        config(self::SETTINGS);
        $this->blade('<x-contribute.licence name="accept_licence" />')->assertSee('CC BY 4.0')->assertSee(route('terms'));
    }

    public function test_erasing_a_contributor_removes_the_person_and_nobody_else(): void
    {
        $user = $this->accountWithRole(UserRole::CONTRIBUTOR);
        $user->forceFill(['email' => 'gone@example.org'])->save();
        $user->createToken('x');
        $other = $this->accountWithRole(UserRole::PARTNER);
        $other->createToken('y');

        $byAccount = $this->submission(['user_id' => $user->id]);
        $byAddress = $this->submission(['submitter_email' => 'gone@example.org', 'status' => 'pending']);
        $unconfirmed = $this->submission(['submitter_email' => 'gone@example.org', 'status' => 'unverified']);
        $others = $this->submission(['user_id' => $other->id]);
        $othersUnconfirmed = $this->submission(['submitter_email' => 'stays@example.org', 'status' => 'unverified']);
        foreach (['gone@example.org', 'stays@example.org'] as $email) {
            SignInLink::create(['email' => $email, 'token_hash' => $email, 'expires_at' => now()->addMinute()]);
        }

        $this->artisan('privacy:erase', ['email' => 'Gone@Example.org'])
            ->expectsConfirmation('Erase the contributor gone@example.org? This cannot be undone.', 'yes')
            ->doesntExpectOutputToContain('Still found in')
            ->assertSuccessful();

        $this->assertModelMissing($user);
        $this->assertModelMissing($unconfirmed);
        foreach ([$byAccount, $byAddress] as $kept) {
            $kept->refresh();
            $this->assertSame([null, null, null], [$kept->user_id, $kept->submitter_email, $kept->ip_hash]);
            $this->assertSame(['name' => 'X'], $kept->payload);
        }

        $this->assertModelExists($other);
        $this->assertSame($other->id, $others->refresh()->user_id);
        $this->assertSame('hash', $others->ip_hash);
        $this->assertSame('stays@example.org', $othersUnconfirmed->refresh()->submitter_email);
        $this->assertSame(['stays@example.org'], SignInLink::pluck('email')->all());
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_nothing_is_erased_without_confirmation(): void
    {
        $user = $this->accountWithRole(UserRole::CONTRIBUTOR);
        $this->artisan('privacy:erase', ['email' => $user->email])
            ->expectsConfirmation("Erase the contributor {$user->email}? This cannot be undone.", 'no')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
    }

    public function test_erasing_says_where_the_address_still_appears(): void
    {
        $staff = $this->accountWithRole(AdminRole::ADMIN);
        $this->submission(['payload' => ['name' => 'X', 'email' => mb_strtoupper($staff->email)]]);

        $this->artisan('privacy:erase', ['email' => $staff->email, '--force' => true])
            ->expectsOutputToContain('Still found in: a staff account')
            ->expectsOutputToContain('Still found in: the contents of submissions')
            ->assertSuccessful();

        $this->assertSame(1, Admin::count());
    }
}
