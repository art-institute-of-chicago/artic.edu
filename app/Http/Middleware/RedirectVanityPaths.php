<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\VanityRedirect;

class RedirectVanityPaths
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $redirect = VanityRedirect::published()->where('path', strtolower($request->path()))->first();

        if ($redirect) {
            return redirect($this->withQueryParameters($redirect->destination, $request->getQueryString()));
        }

        return $next($request);
    }

    /**
     * Merge the incoming request's query parameters into the destination URL,
     * e.g. so that marketing parameters survive the redirect. Parameters
     * already set on the destination take precedence.
     */
    private function withQueryParameters(string $destination, ?string $queryString): string
    {
        if (empty($queryString)) {
            return $destination;
        }

        [$base, $fragment] = array_pad(explode('#', $destination, 2), 2, null);
        [$path, $destinationQuery] = array_pad(explode('?', $base, 2), 2, '');

        parse_str($queryString, $requestParameters);
        parse_str($destinationQuery, $destinationParameters);

        $query = http_build_query(array_merge($requestParameters, $destinationParameters));

        return $path . ($query ? '?' . $query : '') . ($fragment !== null ? '#' . $fragment : '');
    }
}
