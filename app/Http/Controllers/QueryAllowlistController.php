<?php

/**
 * Generated with Claude-Opus-5.5 for nikhil trivedi (ntrivedi), 2026-12-08 [WEB-3550].
 */

namespace App\Http\Controllers;

use App\Libraries\QueryAllowlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Serves the query-parameter allowlists to the cloudflare-routing edge worker.
 */
class QueryAllowlistController extends Controller
{
    public function __invoke(Request $request, QueryAllowlist $allowlist): JsonResponse
    {
        return response()
            ->json($allowlist->export($request->getHost()), 200, [], JSON_UNESCAPED_SLASHES)
            ->setPublic()
            ->setMaxAge(300);
    }
}
