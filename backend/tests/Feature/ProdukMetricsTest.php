<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProdukMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_metrics_endpoint_records_counter_and_histogram_using_route_pattern(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $produk = Produk::create([
            'nama' => 'Monitor UltraWide 34',
            'kategori' => 'Elektronik',
            'harga' => 7500000,
            'stok' => 5,
            'deskripsi' => 'Monitor IPS',
        ]);

        // Kirim 2 permintaan ke endpoint detail berparameter ID
        $this->getJson("/api/produk/{$produk->id}")->assertStatus(200);
        $this->getJson("/api/produk/{$produk->id}")->assertStatus(200);

        $response = $this->get('/metrics');
        $response->assertStatus(200);

        $payload = $response->getContent();
        $this->assertStringContainsString('http_requests_total', $payload);
        $this->assertStringContainsString('http_request_duration_seconds_bucket', $payload);
        $this->assertStringContainsString(
            'http_requests_total{method="GET",route="/api/produk/{produk}",status="200"} 2',
            $payload
        );
        // Pastikan ID mentah tidak masuk ke label Prometheus
        $this->assertStringNotContainsString("/api/produk/{$produk->id}", $payload);
    }
}
