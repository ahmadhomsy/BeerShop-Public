<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    public function index(MetricsService $metrics)
    {
        $registry = $metrics->registry();

        $renderer = new RenderTextFormat();

        return response(
            $renderer->render(
                $registry->getMetricFamilySamples()
            ),
            200
        )->header(
            'Content-Type',
            RenderTextFormat::MIME_TYPE
        );
    }
}