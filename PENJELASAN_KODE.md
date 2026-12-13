# PENJELASAN_KODE.md — Penjelasan Baris demi Baris Fitur SKU & Diskon Promo

Dokumen ini menjelaskan setiap perubahan kode pada fitur **Kode SKU Unik & Diskon Promo Terkendali** (`feat/tugas-8-diskon-sku-produk`).

## 1. Migrasi Basis Data (`backend/database/migrations/2026_12_13_000001_add_sku_and_diskon_persen_to_produks_table.php`)
- `Schema::table('produks', ...)`: Menambahkan kolom `sku` (`VARCHAR(32)`, boleh `NULL`, indeks `UNIQUE`) setelah kolom `id`.
- `DB::statement('ALTER TABLE produks ADD COLUMN diskon_persen INTEGER NOT NULL DEFAULT 0 CHECK (diskon_persen >= 0 AND diskon_persen <= 80)')`: Menambahkan kolom `diskon_persen` dengan nilai bawaan `0` dan pembatasan integritas di tingkat basis data (`0..80`) yang bekerja pada SQLite maupun MariaDB 11.4.
- `down()`: Menghapus indeks unik `sku` terlebih dahulu (`dropUnique(['sku'])`) sebelum menghapus kedua kolom agar rollback aman di SQLite.

## 2. Model `Produk` (`backend/app/Models/Produk.php`)
- `$fillable`: Menambahkan `'sku'` dan `'diskon_persen'` agar dapat diisi melalui *mass assignment* setelah divalidasi.
- `$casts`: Memastikan `'diskon_persen' => 'integer'`.
- `$appends = ['harga_akhir']` & `getHargaAkhirAttribute()`: Menghitung harga setelah diskon secara otomatis (`round($harga * (100 - $diskon) / 100, 2)`) setiap kali model diserialisasi ke JSON tanpa perlu menyimpan kolom redundan di tabel.

## 3. Routing API (`backend/routes/api.php`)
- `Route::get('/produk/promo', [ProdukController::class, 'promo'])` (dan alias `/produks/promo`) ditempatkan di dalam grup `auth:sanctum` dan **sebelum** `Route::apiResource('produk', ...)`, sehingga endpoint dilindungi token (tanpa token `401`) dan tidak tertukar dengan rute detail `/api/produk/{produk}`.

## 4. Controller `ProdukController` (`backend/app/Http/Controllers/ProdukController.php`)
- `normalizeSku(mixed $sku): ?string`: Menghapus spasi di awal/akhir dan mengubah SKU ke huruf kapital (`strtoupper`), atau mengembalikan `null` jika kosong.
- `promo(Request $request)`: Mengambil daftar produk dengan `diskon_persen > 0` dan `stok > 0`, diurutkan menurun berdasarkan `diskon_persen`.
- `store(Request $request)`:
  - Menormalisasi `sku` dan mengisi default `diskon_persen = 0` sebelum validasi.
  - Memvalidasi `sku` unik (`Rule::unique('produks', 'sku')`) dan `diskon_persen` dalam rentang `0..80`.
  - Menggunakan `$validator->after(...)` untuk menolak `422` jika `stok === 0` dan `diskon_persen > 0`.
- `update(Request $request, Produk $produk)`:
  - Menormalisasi `sku` jika dikirim, menggunakan `Rule::unique('produks', 'sku')->ignore($produk->id)` agar produk dapat menyimpan SKU miliknya sendiri namun menolak SKU milik produk lain.
  - Menghitung `$effectiveStok` dan `$effectiveDiskon` dari gabungan request dan data tersimpan di DB, sehingga mengubah `stok` menjadi `0` saat `diskon_persen > 0` tetap ditolak `422`.

## 5. Antarmuka Vue (`frontend/src/views/ProdukView.vue`)
- Menambahkan tombol **Filter Promo Aktif** (`togglePromoFilter`) yang memanggil `GET /api/produk/promo` atau `GET /api/produk`.
- Menampilkan lencana **SKU**, harga coret + lencana persentase diskon + **`harga_akhir`** pada tabel produk.
- Menambahkan input **Kode SKU (Unik)** dan **Diskon Promo (0–80%)** pada modal Tambah/Ubah; apabila backend mengembalikan `HTTP 422`, blok `.alert-danger` menampilkan daftar pesan galat validasi secara langsung kepada pengguna.
