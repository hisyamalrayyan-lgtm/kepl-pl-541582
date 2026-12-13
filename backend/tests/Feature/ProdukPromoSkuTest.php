<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdukPromoSkuTest extends TestCase
{
    use RefreshDatabase;

    private function authHeader(): array
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_store_normalizes_sku_to_uppercase_and_calculates_harga_akhir(): void
    {
        $response = $this->withHeaders($this->authHeader())->postJson('/api/produk', [
            'sku' => '  kb-mech-01  ',
            'nama' => 'Keyboard Mechanical TKL',
            'kategori' => 'Aksesoris',
            'harga' => 500000,
            'stok' => 10,
            'diskon_persen' => 20,
            'deskripsi' => 'Switch tactile hot-swap',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.sku', 'KB-MECH-01')
            ->assertJsonPath('data.diskon_persen', 20)
            ->assertJsonPath('data.harga_akhir', 400000);

        $this->assertDatabaseHas('produks', [
            'sku' => 'KB-MECH-01',
            'diskon_persen' => 20,
        ]);
    }

    public function test_store_rejects_duplicate_sku_case_insensitively_with_422(): void
    {
        $headers = $this->authHeader();

        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'MOU-PRO-01',
            'nama' => 'Mouse Wireless Pro',
            'kategori' => 'Aksesoris',
            'harga' => 350000,
            'stok' => 8,
            'diskon_persen' => 10,
        ])->assertStatus(201);

        $duplicate = $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => '  mou-pro-01 ',
            'nama' => 'Mouse Duplikat',
            'kategori' => 'Aksesoris',
            'harga' => 250000,
            'stok' => 5,
            'diskon_persen' => 0,
        ]);

        $duplicate->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_store_rejects_diskon_above_80_or_negative_with_422(): void
    {
        $headers = $this->authHeader();

        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'MON-85',
            'nama' => 'Monitor 24 Inch',
            'kategori' => 'Monitor',
            'harga' => 2000000,
            'stok' => 5,
            'diskon_persen' => 85,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['diskon_persen']);

        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'MON-NEG',
            'nama' => 'Monitor Negatif',
            'kategori' => 'Monitor',
            'harga' => 2000000,
            'stok' => 5,
            'diskon_persen' => -5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['diskon_persen']);
    }

    public function test_store_rejects_diskon_when_stok_is_zero_with_422(): void
    {
        $response = $this->withHeaders($this->authHeader())->postJson('/api/produk', [
            'sku' => 'SSD-ZERO',
            'nama' => 'SSD NVMe 1TB',
            'kategori' => 'Penyimpanan',
            'harga' => 1200000,
            'stok' => 0,
            'diskon_persen' => 15,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['diskon_persen']);
    }

    public function test_update_rejects_setting_stok_zero_while_diskon_is_active_with_422(): void
    {
        $headers = $this->authHeader();

        $created = $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'RAM-16GB',
            'nama' => 'RAM DDR5 16GB',
            'kategori' => 'Memori',
            'harga' => 900000,
            'stok' => 5,
            'diskon_persen' => 25,
        ])->assertStatus(201);

        $id = $created->json('data.id');

        $this->withHeaders($headers)->putJson("/api/produk/{$id}", [
            'stok' => 0,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['diskon_persen']);
    }

    public function test_update_allows_same_sku_for_same_product_and_rejects_another_product_sku(): void
    {
        $headers = $this->authHeader();

        $p1 = $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'LAP-01',
            'nama' => 'Laptop A',
            'kategori' => 'Laptop',
            'harga' => 10000000,
            'stok' => 4,
            'diskon_persen' => 10,
        ])->assertStatus(201);

        $p2 = $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'LAP-02',
            'nama' => 'Laptop B',
            'kategori' => 'Laptop',
            'harga' => 12000000,
            'stok' => 3,
            'diskon_persen' => 0,
        ])->assertStatus(201);

        $id1 = $p1->json('data.id');
        $id2 = $p2->json('data.id');

        // Updating p1 with its own SKU (lowercase) should succeed
        $this->withHeaders($headers)->putJson("/api/produk/{$id1}", [
            'sku' => 'lap-01',
            'harga' => 9500000,
        ])->assertStatus(200)
            ->assertJsonPath('data.sku', 'LAP-01');

        // Updating p2 with p1's SKU should fail 422
        $this->withHeaders($headers)->putJson("/api/produk/{$id2}", [
            'sku' => 'lap-01',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_promo_endpoint_requires_auth_and_returns_only_active_discounted_products_sorted_desc(): void
    {
        // Unauthenticated -> 401
        $this->getJson('/api/produk/promo')->assertStatus(401);

        $headers = $this->authHeader();

        // Promo 10%, stok 4
        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'PRM-10',
            'nama' => 'Headset Gaming',
            'kategori' => 'Audio',
            'harga' => 400000,
            'stok' => 4,
            'diskon_persen' => 10,
        ])->assertStatus(201);

        // Promo 35%, stok 6
        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'PRM-35',
            'nama' => 'Webcam 1080p',
            'kategori' => 'Kamera',
            'harga' => 600000,
            'stok' => 6,
            'diskon_persen' => 35,
        ])->assertStatus(201);

        // Non-promo (diskon 0%), stok 10
        $this->withHeaders($headers)->postJson('/api/produk', [
            'sku' => 'REG-00',
            'nama' => 'Kabel USB-C',
            'kategori' => 'Aksesoris',
            'harga' => 50000,
            'stok' => 10,
            'diskon_persen' => 0,
        ])->assertStatus(201);

        $res = $this->withHeaders($headers)->getJson('/api/produk/promo');

        $res->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.sku', 'PRM-35')
            ->assertJsonPath('data.0.harga_akhir', 390000)
            ->assertJsonPath('data.1.sku', 'PRM-10')
            ->assertJsonPath('data.1.harga_akhir', 360000);
    }
}
