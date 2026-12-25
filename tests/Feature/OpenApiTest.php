<?php

namespace Tests\Feature;

use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Fails when an endpoint or query parameter changes without updating docs/openapi.yaml.
 */
class OpenApiTest extends TestCase
{
    public function test_the_openapi_file_lists_exactly_the_existing_endpoints(): void
    {
        $spec = Yaml::parseFile(base_path('docs/openapi.yaml'));
        $normalise = fn (string $path) => preg_replace('/\{\w+\}/', '{}', ltrim($path, '/'));

        $documented = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach (array_intersect(array_keys($operations), ['get', 'post', 'put', 'patch', 'delete']) as $method) {
                $documented[] = strtoupper($method).' '.$normalise($path);
            }
        }

        $existing = [];
        foreach (app('router')->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/')) {
                $existing[] = $route->methods()[0].' '.$normalise($route->uri());
            }
        }

        $this->assertEqualsCanonicalizing(array_unique($existing), array_unique($documented), 'Run "composer docs"');
    }

    public function test_the_openapi_file_lists_the_institution_filters(): void
    {
        $spec = Yaml::parseFile(base_path('docs/openapi.yaml'));
        $documented = array_column($spec['paths']['/api/v1/institutions']['get']['parameters'], 'name');

        foreach (['country', 'region', 'city', 'type', 'ownership_type', 'accreditation_status', 'tag', 'sort', 'include', 'updated_since'] as $filter) {
            $this->assertContains($filter, $documented, 'Run "composer docs"');
        }
    }
}
