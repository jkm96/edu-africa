<?php

namespace Tests\Feature;

use App\Utils\Enums\UserRole;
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

    public function test_the_logo_leads_to_the_homepage_from_every_panel(): void
    {
        $logo = '<a href="'.route('home').'" class="py-2 font-semibold">EduAfrika</a>';

        foreach (['/', '/contribute', '/admin/login'] as $page) {
            $this->get($page)->assertOk()->assertSee($logo, false);
        }

        $this->signIn(UserRole::MODERATOR);
        $this->get('/admin')->assertOk()->assertSee($logo, false)->assertSee('Overview');
    }
}
