<?php

/**
 * Generated with Claude-Opus-5.5 for nikhil trivedi (ntrivedi), 2026-12-08 [WEB-3550].
 */

namespace App\Libraries;

use App\Http\Middleware\SanitizeQueryParameters;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Exports the query-parameter allowlists that SanitizeQueryParameters applies,
 * so the cloudflare-routing edge worker can apply the same ones without keeping
 * its own copy. routes/web.php stays the only place they are defined.
 *
 * Each GET route becomes a regular expression (Laravel's own compiled route
 * regex, rewritten so JavaScript accepts it) and the parameters allowed on it.
 * Routes are listed in the order Laravel tries them, so the first pattern that
 * matches a path is the route Laravel would use.
 */
class QueryAllowlist
{
    public const VERSION = 1;

    public function __construct(private Router $router)
    {
    }

    /**
     * @param string $host The host the routes are exported for, e.g. www.artic.edu
     */
    public function export(string $host): array
    {
        // The router only knows the middleware groups once the HTTP kernel is built
        app(Kernel::class);

        return [
            'version' => self::VERSION,
            'global' => SanitizeQueryParameters::GLOBAL_PARAMS,
            'routes' => collect($this->routes($host))
                ->map(fn (Route $route) => [
                    'pattern' => self::pattern($route),
                    'params' => $this->sanitizes($route) ? SanitizeQueryParameters::allowedFor($route) : null,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * GET routes that answer on the host, in the order RouteCollection::match
     * tries them: registration order, with fallback routes last. Web routes are
     * bound to the requesting host (see bootstrap/app.php); routes bound to
     * other hosts, such as the kiosk and public API ones, are left out.
     *
     * API routes are left out too: Laravel doesn't sanitize them, and the
     * worker passes /api/ through without consulting the allowlist.
     */
    private function routes(string $host): array
    {
        [$fallbacks, $routes] = collect($this->router->getRoutes()->get('GET'))
            ->filter(fn (Route $route) => self::answersOn($route, $host))
            ->reject(fn (Route $route) => in_array('api', $route->middleware(), true))
            ->partition(fn (Route $route) => $route->isFallback);

        return $routes->merge($fallbacks)->all();
    }

    /**
     * The same check as Laravel's HostValidator.
     */
    private static function answersOn(Route $route, string $host): bool
    {
        $hostRegex = $route->toSymfonyRoute()->compile()->getHostRegex();

        return $hostRegex === null || preg_match($hostRegex, $host) === 1;
    }

    private function sanitizes(Route $route): bool
    {
        return in_array(SanitizeQueryParameters::class, $this->router->gatherRouteMiddleware($route), true);
    }

    /**
     * The route's compiled regex, which Laravel matches against
     * '/' . trim(rawurldecode($path), '/'), as a JavaScript-compatible pattern:
     * - remove the PCRE delimiters and flags
     * - `(?P<name>` named groups become `(?<name>`
     * - possessive quantifiers (`++`, `*+`, `?+`) become greedy ones, which
     *   match the same strings here because each is followed by `/` or the end
     *
     * Use it with the `s` flag, as Laravel does.
     */
    public static function pattern(Route $route): string
    {
        $regex = $route->toSymfonyRoute()->compile()->getRegex();

        // Symfony writes `{^...$}sDu`
        $pattern = substr($regex, 1, strrpos($regex, '}') - 1);
        $pattern = str_replace('(?P<', '(?<', $pattern);

        return preg_replace('/(?<!\\\\)([+*?])\+/', '$1', $pattern);
    }
}
