<?php

namespace App\Http\Middleware;

use App\Services\ProdukMetricsRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordProdukMetrics
{
    public function __construct(private readonly ProdukMetricsRegistry $registry)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->path() === 'metrics') {
            return $next($request);
        }

        $start = microtime(true);
        $response = $next($request);
        $elapsed = max(0.0, microtime(true) - $start);

        try {
            $routeUri = $request->route()?->uri();
            $normalizedRoute = $routeUri !== null ? '/'.ltrim($routeUri, '/') : 'unmatched';

            $this->registry->observeRequest(
                $request->method(),
                $normalizedRoute,
                $response->getStatusCode(),
                $elapsed
            );
        } catch (Throwable) {
            // Pencatatan metrik tidak boleh memengaruhi respons API pengguna
        }

        return $response;
    }
}
