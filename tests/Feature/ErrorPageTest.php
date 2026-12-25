<?php

namespace Tests\Feature;

use App\Utils\Enums\AdminRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int, string}>
     */
    public static function pages(): array
    {
        return [
            '403' => [403, 'You do not have access to this page'],
            '404' => [404, 'Page not found'],
            '418, without its own page' => [418, 'This request did not work'],
            '419' => [419, 'This page has expired'],
            '429' => [429, 'Too many requests'],
            '500' => [500, 'Something went wrong'],
            '502, without its own page' => [502, 'Something went wrong'],
            '503' => [503, 'Down for maintenance'],
        ];
    }

    #[DataProvider('pages')]
    public function test_errors_have_a_page_that_hides_details(int $status, string $title): void
    {
        Route::get('/broken', fn () => abort($status, 'Internal detail'));

        $this->get('/broken')->assertStatus($status)
            ->assertSee($title)
            ->assertSee("Error {$status}")
            ->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('Internal detail');
    }

    public function test_a_crash_shows_the_error_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/broken', fn () => throw new RuntimeException('Internal detail'));

        $this->get('/broken')->assertStatus(500)->assertSee('Something went wrong')->assertDontSee('Internal detail');
    }

    public function test_staff_without_permission_see_the_error_page(): void
    {
        $this->signIn(AdminRole::MODERATOR);

        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/users')
            ->assertForbidden()->assertSee('You do not have access to this page');
    }

    public function test_api_errors_stay_json(): void
    {
        $this->get('/api/v1/unknown')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
