<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Attaches horizontal-cluster node metadata headers to every HTTP response
 * for load-balancing verification without altering API security policies.
 */
class ClusterNodeHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Backend-Node', env('APP_NODE_ID', gethostname()));
        $response->headers->set('X-Backend-Hostname', (string) gethostname());
        $response->headers->set('X-Session-Driver', (string) config('session.driver'));

        return $response;
    }
}
