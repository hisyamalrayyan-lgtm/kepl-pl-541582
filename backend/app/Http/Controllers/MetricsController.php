<?php

namespace App\Http\Controllers;

use App\Services\ProdukMetricsRegistry;
use Illuminate\Http\Response;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    public function __invoke(ProdukMetricsRegistry $registry): Response
    {
        return response($registry->exportMetrics(), 200, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
        ]);
    }
}
