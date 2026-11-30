<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\MetricsService;

class PrometheusMetricsMiddleware
{
    public function handle($request, Closure $next)
    {
        $start = microtime(true);

        $response = $next($request);

        $duration = microtime(true) - $start;

        $registry = app(MetricsService::class)
            ->registry();

        // Request Counter
        $counter = $registry->getOrRegisterCounter(
            'beershop',
            'http_requests_total',
            'Total Requests'
        );

        $counter->inc();

        // Response Time Histogram
        $histogram = $registry->getOrRegisterHistogram(
            'beershop',
            'request_duration_seconds',
            'Request Duration',
            ['route']
        );

        $histogram->observe(
            $duration,
            [$request->path()]
        );

        return $response;
    }
}