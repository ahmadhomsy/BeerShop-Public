<?php

namespace App\Services;

use Prometheus\CollectorRegistry;
use Prometheus\Storage\Redis;

class MetricsService
{
    private CollectorRegistry $registry;

    public function __construct()
    {
        $adapter = new Redis([
            'host' => env('REDIS_HOST'),
            'port' => env('REDIS_PORT'),
        ]);

        $this->registry = new CollectorRegistry($adapter);
    }

    public function registry(): CollectorRegistry
    {
        return $this->registry;
    }
     public static function incrementRequests()
    {
        $counter = app('prometheus')
            ->getOrRegisterCounter(
                'app',
                'http_requests_total',
                'All HTTP requests'
            );

        $counter->inc();
    }
}