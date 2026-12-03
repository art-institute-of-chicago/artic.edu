<?php

/**
 * Generated with Claude-Opus-5.5 for nikhil trivedi (ntrivedi), 2026-12-03 [WEB-3550].
 */

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Routes that rely on the session must stay outside the group in routes/web.php
 * that drops the session and sends public cache headers.
 */
class SessionRoutesTest extends BaseTestCase
{
    public static function sessionRoutes(): array
    {
        return [
            'ajaxData (CSRF token)' => ['GET', '/ajaxData'],
            'subscribe' => ['POST', '/subscribe'],
            'educator admission form' => ['GET', '/educators/visit-on-my-own/educator-admission-request'],
            'educator admission thanks' => ['GET', '/educators/visit-on-my-own/educator-admission-request/thanks'],
            'educator admission submit' => ['POST', '/educators/visit-on-my-own/educator-admission-request'],
            'filming proposal form' => ['GET', '/press/filming-policy/filming-photo-shoot-proposal-form'],
            'filming proposal thanks' => ['GET', '/press/filming-policy/filming-photo-shoot-proposal-form/thanks'],
            'filming proposal submit' => ['POST', '/press/filming-policy/filming-photo-shoot-proposal-form'],
            'email subscriptions form' => ['GET', '/email-subscriptions'],
            'email subscriptions thanks' => ['GET', '/email-subscriptions/thanks'],
            'email subscriptions submit' => ['POST', '/email-subscriptions'],
            'basic auth page' => ['GET', '/press/art-institute-images'],
        ];
    }

    public static function cachedRoutes(): array
    {
        return [
            'collection' => ['GET', '/collection'],
            'generic page' => ['GET', '/visit'],
            'my museum tour' => ['GET', '/my-museum-tour/1'],
        ];
    }

    #[DataProvider('sessionRoutes')]
    public function test_route_keeps_session_and_is_not_publicly_cached(string $method, string $uri): void
    {
        $middleware = $this->middlewareFor($method, $uri);

        $this->assertContains(StartSession::class, $middleware);
        $this->assertEmpty($this->cacheHeaderMiddleware($middleware));
    }

    #[DataProvider('cachedRoutes')]
    public function test_route_is_sessionless_and_publicly_cached(string $method, string $uri): void
    {
        $middleware = $this->middlewareFor($method, $uri);

        $this->assertNotContains(StartSession::class, $middleware);
        $this->assertNotEmpty($this->cacheHeaderMiddleware($middleware));
    }

    public function test_basic_auth_page_still_requires_credentials(): void
    {
        config(['aic.http_username' => 'user', 'aic.http_password' => 'secret']);

        $response = $this->get('/press/art-institute-images');

        $response->assertStatus(401);
        $response->assertHeader('WWW-Authenticate', 'Basic');
        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));
    }

    private function middlewareFor(string $method, string $uri): array
    {
        // The HTTP kernel registers the middleware groups with the router when
        // it's built, which hasn't happened yet if no request has been made
        $this->app->make(HttpKernel::class);

        $route = Route::getRoutes()->match(Request::create($uri, $method));

        return app('router')->gatherRouteMiddleware($route);
    }

    private function cacheHeaderMiddleware(array $middleware): array
    {
        return array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, SetCacheHeaders::class));
    }
}
