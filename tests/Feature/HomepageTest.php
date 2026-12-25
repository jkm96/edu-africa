<?php

namespace Tests\Feature;

use App\Utils\Enums\AdminRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_introduces_the_api(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(url('/api/v1/institutions'))
            ->assertSee('href="/docs"', false)
            ->assertSee('href="'.route('contribute.home').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_the_logo_leads_to_the_homepage_and_for_staff_to_the_overview(): void
    {
        $logo = fn (string $route) => '<a href="'.route($route).'" data-logo';

        foreach (['/', '/contribute', '/admin/login'] as $page) {
            $this->get($page)->assertOk()->assertSee($logo('home'), false);
        }

        $this->signIn(AdminRole::MODERATOR);
        $this->get('/admin')->assertOk()->assertSee($logo('admin.dashboard'), false)->assertSee('Overview');
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/two-factor')->assertSee($logo('admin.dashboard'), false);
    }

    public function test_the_header_and_the_content_share_one_container(): void
    {
        $pages = ['/', '/contribute', '/contribute/track', '/contribute/sign-in', '/admin/login', '/no-such-page'];
        $check = function (string $page) {
            $html = $this->get($page)->getContent();
            foreach (['header', 'main'] as $part) {
                $this->assertMatchesRegularExpression("~<{$part}[^>]*>\s*<div data-container class=\"[^\"]*mx-auto w-full max-w-6xl px-4 sm:px-6~", $html, "{$part} of {$page}");
            }
        };

        array_map($check, $pages);
        $this->signIn(AdminRole::MODERATOR);
        array_map($check, ['/admin', '/admin/submissions', '/admin/institutions']);
    }

    public function test_the_homepage_shows_the_size_of_the_catalogue(): void
    {
        $this->get('/')->assertOk()->assertViewHas('catalogue', ['institutions' => 0, 'programs' => 0, 'countries' => 0]);
    }
}
