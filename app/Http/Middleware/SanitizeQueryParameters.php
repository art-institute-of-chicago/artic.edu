<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanitize incoming query params: only allow valid search params to be returned in the response.
 * If disallowed params are present, redirect to the same URL with only allowed keys.
 *
 * The same allowlists are published at /api/v1/query-allowlist.json (see
 * App\Libraries\QueryAllowlist) for the cloudflare-routing edge worker.
 */
class SanitizeQueryParameters
{
    public const ROUTE_PARAM_KEY = 'allowed_query_params';

    /**
     * Query parameters allowed on every route.
     */
    public const GLOBAL_PARAMS = [
        'q',
        'page',
        'nocache',
        'print',

        // Marketing parameters
        'utm',
        'utm_id',
        'utm_campaign',
        'utm_content',
        'utm_medium',
        'utm_source',
        'utm_term',
        'dclid',
        'gclid',
        'gbraid',
        'wbraid',
        'gad_source',
        'gad_campaignid',
        'fbclid',
        'ttclid',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $allowedParams = self::allowedFor($request->route());

        // Sanitize the incoming request
        $currentQuery = $request->query();
        $sanitizedQuery = array_intersect_key($currentQuery, array_flip($allowedParams));

        if ($sanitizedQuery !== $currentQuery) {
            return redirect()->to($request->url() . (empty($sanitizedQuery) ? '' : ('?' . http_build_query($sanitizedQuery))));
        }

        return $next($request);
    }

    /**
     * The query parameters allowed on a route: those defined in the routes,
     * merged with the global list.
     */
    public static function allowedFor(Route $route): array
    {
        return collect($route->getAction(self::ROUTE_PARAM_KEY))
            ->merge(self::GLOBAL_PARAMS)
            ->unique()
            ->filter()
            ->values()
            ->all();
    }
}
