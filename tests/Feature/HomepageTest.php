<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_the_homepage_introduces_the_api(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(url('/api/v1/institutions'))
            ->assertSee('href="/docs"', false)
            ->assertSee('href="'.route('contribute.home').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }
}
