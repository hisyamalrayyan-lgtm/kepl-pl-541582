<?php

namespace App\Services;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Histogram;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;
use Prometheus\Storage\Predis;
use Throwable;

class ProdukMetricsRegistry
{
    private CollectorRegistry $registry;

    private Counter $httpRequestsTotal;

    private Histogram $httpRequestDuration;

    private string $activeDriver = 'in_memory';

    public function __construct(?Adapter $adapter = null)
    {
        $storage = $adapter ?? $this->resolveStorageAdapter();
        $this->registry = new CollectorRegistry($storage, false);

        $this->httpRequestsTotal = $this->registry->getOrRegisterCounter(
            '',
            'http_requests_total',
            'Total HTTP requests handled by Katalog Produk API',
            ['method', 'route', 'status']
        );

        $this->httpRequestDuration = $this->registry->getOrRegisterHistogram(
            '',
            'http_request_duration_seconds',
            'HTTP request latency distribution in seconds for Katalog Produk API',
            ['method', 'route', 'status'],
            [0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0]
        );
    }

    public function observeRequest(string $method, string $routePattern, int $statusCode, float $durationSeconds): void
    {
        $labels = [strtoupper($method), $routePattern, (string) $statusCode];
        $this->httpRequestsTotal->inc($labels);
        $this->httpRequestDuration->observe($durationSeconds, $labels);
    }

    public function exportMetrics(): string
    {
        return (new RenderTextFormat())->render($this->registry->getMetricFamilySamples());
    }

    public function driverName(): string
    {
        return $this->activeDriver;
    }

    private function resolveStorageAdapter(): Adapter
    {
        $redisHost = env('PROMETHEUS_REDIS_HOST', env('REDIS_HOST'));

        if (! app()->runningUnitTests() && is_string($redisHost) && $redisHost !== '') {
            try {
                Predis::setPrefix('katalog_produk_prom_');
                $adapter = new Predis([
                    'host' => $redisHost,
                    'port' => (int) env('PROMETHEUS_REDIS_PORT', env('REDIS_PORT', 6379)),
                    'timeout' => 1.5,
                    'read_write_timeout' => 1.5,
                ]);
                $this->activeDriver = 'redis';

                return $adapter;
            } catch (Throwable) {
                // Fallback aman ke InMemory bila Redis sementara tidak tersedia
            }
        }

        $this->activeDriver = 'in_memory';

        return new InMemory();
    }
}
