<?php

/**
 * Generated with Claude-Opus-5.5 for nikhil trivedi (ntrivedi), 2026-12-03 [WEB-3550].
 */

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use App\Http\Middleware\SanitizeQueryParameters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Query parameters that controllers read must be allowed on their routes, or
 * SanitizeQueryParameters redirects them away. The edge worker in the
 * cloudflare-routing repo reads the same lists from /api/v1/query-allowlist.json.
 */
class RouteQueryAllowlistTest extends BaseTestCase
{
    public static function allowedParameters(): array
    {
        return [
            'press releases year and month' => ['/press/press-releases?year=2024&month=5'],
            'press archive year' => ['/press/archive?year=2019'],
            'artist explore further' => ['/artists/35809/claude-monet?ef-style_ids=TM-1'],
            'highlight explore further' => ['/highlights/7/some-highlight?ef-all_ids=1'],
            'exhibition search time' => ['/search/exhibitions?q=monet&time=past'],
            'enews email' => ['/enews?e=abc&unsubscribe=1'],
            'print everywhere' => ['/visit?print=true'],
            'collection filters' => ['/collection?q=monet&style_ids=TM-1&is_on_view=1'],
            'category search keeps collection filters' => ['/collection/categorySearch/artists?categoryQuery=mon&style_ids=TM-1&is_on_view=1&sort_by=title'],
            'landing page search' => ['/landingpages/1/publications?search=monet&filter=catalogue'],
            'generic page search' => ['/publications?search=monet&filter=catalogue'],
            'print publications category' => ['/print-publications?category=3'],
            'video transcript' => ['/videos/12/some-video?transcript=true'],
            'playlist video transcript' => ['/playlists/3/videos/12/some-video?transcript=true'],
        ];
    }

    public static function disallowedParameters(): array
    {
        return [
            'artist unknown filter' => ['/artists/35809/claude-monet?ef-unknown=1', '/artists/35809/claude-monet'],
            'press releases unknown' => ['/press/press-releases?year=2024&spam=1', '/press/press-releases?year=2024'],
            'search time on other tabs' => ['/search/artists?q=monet&time=past', '/search/artists?q=monet'],
            'category search unknown' => ['/collection/categorySearch/artists?categoryQuery=mon&spam=1', '/collection/categorySearch/artists?categoryQuery=mon'],
            'print publications unknown' => ['/print-publications?category=3&spam=1', '/print-publications?category=3'],
            'transcript on other pages' => ['/articles/5/some-article?transcript=true', '/articles/5/some-article'],
        ];
    }

    #[DataProvider('allowedParameters')]
    public function test_parameters_are_allowed(string $uri): void
    {
        $this->assertNull($this->redirectFor($uri));
    }

    #[DataProvider('disallowedParameters')]
    public function test_other_parameters_are_removed(string $uri, string $expected): void
    {
        $this->assertEquals(url($expected), $this->redirectFor($uri));
    }

    public function test_enews_passes_parameters_to_the_form(): void
    {
        $this->get('/enews?e=abc&unsubscribe=1')
            ->assertRedirect(route('forms.email-subscriptions', ['e' => 'abc', 'unsubscribe' => 1]));
    }

    /**
     * Run SanitizeQueryParameters against the route matching the URI and return
     * the URL it redirects to, or null when the request is let through.
     */
    private function redirectFor(string $uri): ?string
    {
        $request = Request::create($uri);
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        $response = (new SanitizeQueryParameters())->handle($request, fn () => response('ok'));

        return $response->isRedirect() ? $response->headers->get('Location') : null;
    }
}
