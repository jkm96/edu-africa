<?php

namespace Tests\Feature;

use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What a public site needs around its pages: HTTPS, search engines, shared links, cookies and working links.
 */
class LaunchTest extends TestCase
{
    use RefreshDatabase;

    private const LEGAL = ['legal.operator' => 'Jane Operator', 'legal.email' => 'privacy@example.org', 'legal.host' => 'Example Cloud (Germany)'];

    protected function setUp(): void
    {
        parent::setUp();
        config(self::LEGAL);
    }

    public function test_http_leads_to_https_where_the_site_has_it(): void
    {
        config(['app.url' => 'https://edu.example']);

        $this->get('http://edu.example/contribute?a=1')->assertStatus(301)->assertRedirect('https://edu.example/contribute?a=1');
        // The address never comes from the request, or a forged one could send people elsewhere.
        $this->get('http://evil.example/')->assertRedirect('https://edu.example/');
        $this->postJson('http://edu.example/api/v1/submissions')->assertStatus(308);
        $this->get('http://edu.example/up')->assertOk();

        foreach (['/', '/docs', '/api/v1/countries', '/no-such-page'] as $page) {
            $this->get("https://edu.example{$page}")->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        }
    }

    public function test_https_is_not_forced_without_it(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->get('http://localhost/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_listed_pages_describe_themselves(): void
    {
        $seen = [];
        foreach (Seo::routes() as $route) {
            $html = (string) $this->get(route($route, ['utm_source' => 'x']))->assertOk()
                ->assertDontSee('content="noindex"', false)
                ->assertSee('<link rel="canonical" href="'.Seo::page($route).'">', false)
                ->assertSee('<meta property="og:image" content="'.url('/images/social.png').'">', false)
                ->getContent();

            foreach (['~<title>(.+?)</title>~', '~<meta name="description" content="(.{40,170})">~'] as $pattern) {
                $this->assertSame(1, preg_match_all($pattern, $html, $found), "{$pattern} on {$route}");
                $this->assertNotContains($found[1][0], $seen, $route);
                $seen[] = $found[1][0];
            }
            // Scribe gives every chapter of the documentation its own main heading.
            if ($route !== 'scribe') {
                $this->assertSame(1, substr_count($html, '<h1'), "One main heading on {$route}");
            }
        }
    }

    public function test_listed_addresses_do_not_follow_the_host_of_the_visit(): void
    {
        config(['app.url' => 'http://edu.example']);

        $this->get('http://other.example/contribute')->assertSee('<link rel="canonical" href="http://edu.example/contribute">', false);
        $this->get('http://other.example/')->assertSee('content="http://edu.example/images/social.png"', false);
        $this->get('http://other.example/sitemap.xml')->assertSee('<loc>http://edu.example/docs</loc>', false)->assertDontSee('other.example');
    }

    /**
     * @return list<array{string}>
     */
    public static function unlisted(): array
    {
        return array_map(fn (string $page) => [$page], [
            '/contribute/sign-in', '/contribute/sign-in/token', '/contribute/new', '/contribute/track', '/admin/login', '/no-such-page',
        ]);
    }

    #[DataProvider('unlisted')]
    public function test_other_pages_ask_not_to_be_listed(string $page): void
    {
        $this->get($page)->assertSee('<meta name="robots" content="noindex">', false)->assertDontSee('rel="canonical"', false);
    }

    public function test_the_sitemap_has_exactly_the_listed_pages(): void
    {
        $listed = function () {
            $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
            $this->assertEmpty($response->headers->getCookies());

            return array_map('strval', simplexml_load_string((string) $response->getContent())->xpath('//*[local-name()="loc"]'));
        };

        $pages = [url('/').'/', url('/contribute'), url('/docs')];
        $this->assertSame([...$pages, url('/privacy'), url('/terms')], $listed());
        config(['legal.email' => '']);
        $this->assertSame($pages, $listed());

        $robots = $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /api/')->assertSee('Sitemap: '.url('/sitemap.xml'));
        $this->assertEmpty($robots->headers->getCookies());
        // A file with this name would hide the route.
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_the_icons_and_the_social_image_exist(): void
    {
        $this->assertSame([1200, 630], array_slice((array) getimagesize(public_path('images/social.png')), 0, 2));
        $this->assertSame([180, 180], array_slice((array) getimagesize(public_path('apple-touch-icon.png')), 0, 2));
        $this->assertLessThan(100_000, filesize(public_path('images/social.png')));

        foreach (['/', '/docs', '/no-such-page'] as $page) {
            preg_match_all('~<link rel="(?:icon|apple-touch-icon)" href="([^"]+)"~', (string) $this->get($page)->getContent(), $icons);
            $this->assertCount(3, $icons[1], $page);
            foreach ($icons[1] as $icon) {
                $this->assertGreaterThan(0, filesize(public_path($icon)), $icon);
            }
        }
    }

    /**
     * There is no consent banner, because every cookie is needed. Whoever adds another kind must add one.
     */
    public function test_public_pages_set_only_necessary_cookies(): void
    {
        foreach ([...array_map(route(...), Seo::routes()), '/contribute/sign-in', '/contribute/new', '/contribute/track'] as $page) {
            foreach ($this->get($page)->assertOk()->headers->getCookies() as $cookie) {
                $this->assertContains($cookie->getName(), ['XSRF-TOKEN', config('session.cookie')], $page);
            }
        }
    }

    public function test_every_link_on_the_public_pages_works(): void
    {
        Storage::fake('local');
        $this->artisan('data:export')->assertSuccessful();

        $links = [];
        foreach ([...array_map(route(...), Seo::routes()), '/contribute/sign-in', '/contribute/new', '/contribute/track', '/no-such-page'] as $page) {
            preg_match_all('~\s(?:href|src)="([^"#]+)~', (string) $this->get($page)->getContent(), $found);
            foreach ($found[1] as $link) {
                $link = html_entity_decode($link);
                if (str_starts_with($link, '/') || str_starts_with($link, url('/'))) {
                    $links[$link] = $page;
                }
            }
        }

        $this->assertGreaterThan(15, count($links));
        foreach ($links as $link => $page) {
            if (! is_file(public_path((string) parse_url($link, PHP_URL_PATH)))) {
                $this->assertSame(200, $this->get($link)->getStatusCode(), "{$link} on {$page}");
            }
        }
    }

    public function test_the_documentation_belongs_to_this_site(): void
    {
        // As after a fresh deploy: nothing that Scribe leaves in storage.
        Storage::fake('local');
        config(['app.url' => 'http://edu.example:8080/']);

        $html = (string) $this->get('/docs')->assertOk()
            ->assertSee('var tryItOutBaseUrl = "http://edu.example:8080"', false)
            ->assertDontSee('maximum-scale')
            ->getContent();
        $this->assertDoesNotMatchRegularExpression('~<(?:script|link rel="stylesheet"|img)[^>]+(?:src|href)="(?!/[^/]|'.preg_quote(url('/'), '~').'/)~', $html);
        $this->assertDoesNotMatchRegularExpression('~http://localhost/api~', $html);

        $this->get('/docs.openapi')->assertOk()->assertSee("url: 'http://edu.example:8080'", false)->assertDontSee('http://localhost');
        $this->get('/docs.postman')->assertOk()->assertHeader('Content-Type', 'application/json')->assertJsonPath('info.name', 'EduAfrika API Documentation')->assertDontSee('http://localhost');
    }
}
