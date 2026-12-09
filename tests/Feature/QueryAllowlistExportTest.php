<?php

/**
 * Generated with Claude-Opus-5.5 for nikhil trivedi (ntrivedi), 2026-12-08 [WEB-3550].
 */

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use App\Http\Middleware\SanitizeQueryParameters;
use App\Libraries\QueryAllowlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The cloudflare-routing edge worker applies the allowlists published at
 * /api/v1/query-allowlist.json. These tests check that the export says what
 * SanitizeQueryParameters does.
 */
class QueryAllowlistExportTest extends BaseTestCase
{
    public function test_endpoint_publishes_the_allowlists(): void
    {
        $response = $this->get('/api/v1/query-allowlist.json');

        $response->assertOk()
            ->assertJsonPath('version', QueryAllowlist::VERSION)
            ->assertJsonPath('global', SanitizeQueryParameters::GLOBAL_PARAMS)
            ->assertJsonStructure(['routes' => [['pattern', 'params']]]);

        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=300', $response->headers->get('Cache-Control'));
        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_patterns_work_in_javascript_syntax(): void
    {
        foreach ($this->export()['routes'] as $route) {
            $this->assertStringNotContainsString('(?P<', $route['pattern']);
            $this->assertDoesNotMatchRegularExpression('/(?<!\\\\)[+*?]\+/', $route['pattern'], 'Possessive quantifier in ' . $route['pattern']);
            $this->assertNotFalse(@preg_match($this->delimit($route['pattern']), ''), 'Invalid pattern ' . $route['pattern']);
        }
    }

    /**
     * API routes are left out because the worker passes /api/ through without
     * consulting the allowlist. That's only safe while every API route is
     * under /api/; one elsewhere would fall to another pattern, such as the
     * catch-all, and lose query keys Laravel allows.
     */
    public function test_api_routes_are_left_out(): void
    {
        foreach ($this->export()['routes'] as $route) {
            $this->assertStringStartsNotWith('^/api/', $route['pattern']);
        }
    }

    public function test_every_api_route_is_under_api(): void
    {
        $apiRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('api', $route->middleware(), true));

        $this->assertNotEmpty($apiRoutes);

        // `/api` itself only redirects to /api/v1 without the query string, so
        // it doesn't matter which allowlist the worker applies to it
        $apiRoutes = $apiRoutes->reject(fn ($route) => $route->uri() === 'api');

        foreach ($apiRoutes as $route) {
            $this->assertStringStartsWith('api/', $route->uri(), "API route {$route->uri()} isn't under /api/, so the worker would apply another route's allowlist to it");
        }
    }

    public static function paths(): array
    {
        return collect([
            '/',
            '/collection',
            '/collection/',
            '/collection/categorySearch/artists',
            '/artworks/27992',
            '/artworks/27992/a-sunday-on-la-grande-jatte',
            '/artworks/27992/exploreFurther',
            '/artworks/27992/size.jpg',
            '/artworks/recentlyViewed',
            '/artists/35809/claude-monet',
            '/events/5/ics',
            '/events/5/some-event',
            '/events',
            '/digital-publications/3/a-publication/content',
            '/digital-publications/3/a-publication/7/an-article',
            '/press/press-releases',
            '/press/art-institute-images',
            '/enews',
            '/email-subscriptions',
            '/landingpages/2',
            '/landingpages/2/publications',
            '/videos/4/a-video',
            '/playlists/3/videos/4/a-video',
            '/print-publications',
            '/my-museum-tour/9',
            '/p/abc123',
            '/visit',
            '/visit/deeper/page',
            '/caf%C3%A9',
        ])->mapWithKeys(fn ($path) => [$path => [$path]])->all();
    }

    /**
     * The first exported pattern matching a path must give the same allowlist
     * as the route Laravel matches, so the worker and Laravel agree.
     */
    #[DataProvider('paths')]
    public function test_first_matching_pattern_agrees_with_laravel(string $path): void
    {
        // Exporting first also builds the HTTP kernel, which registers the
        // middleware groups that gatherRouteMiddleware expands
        $exported = $this->exportedParamsFor($path);

        $route = Route::getRoutes()->match(Request::create($path));
        $expected = in_array(SanitizeQueryParameters::class, Route::gatherRouteMiddleware($route), true)
            ? SanitizeQueryParameters::allowedFor($route)
            : null;

        $this->assertSame($expected, $exported);
    }

    private function exportedParamsFor(string $path): ?array
    {
        // How Laravel's UriValidator prepares the path
        $subject = '/' . trim(rawurldecode($path), '/');

        foreach ($this->export()['routes'] as $route) {
            if (preg_match($this->delimit($route['pattern']), $subject)) {
                return $route['params'];
            }
        }

        $this->fail("No exported pattern matches {$path}");
    }

    private function export(): array
    {
        return $this->get('/api/v1/query-allowlist.json')->json();
    }

    private function delimit(string $pattern): string
    {
        return '#' . str_replace('#', '\#', $pattern) . '#s';
    }
}
