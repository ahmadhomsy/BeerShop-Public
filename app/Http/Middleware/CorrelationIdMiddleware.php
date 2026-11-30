<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;

class CorrelationIdMiddleware
{
    public function handle($request, Closure $next)
    {
        $correlationId = Str::uuid()->toString();

$request->attributes->set(
    'correlation_id',
    $correlationId
);

app()->instance(
    'correlation_id',
    $correlationId
);
        return $next($request);
    }
}