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
        $logo = fn (string $route) => '<a href="'.route($route).'" class="py-2 font-semibold">EduAfrika</a>';

        foreach (['/', '/contribute', '/admin/login'] as $page) {
            $this->get($page)->assertOk()->assertSee($logo('home'), false);
        }

        $this->signIn(AdminRole::MODERATOR);
        $this->get('/admin')->assertOk()->assertSee($logo('admin.dashboard'), false)->assertSee('Overview');
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/two-factor')->assertSee($logo('admin.dashboard'), false);
    }
}
