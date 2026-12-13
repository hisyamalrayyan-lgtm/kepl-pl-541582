# DECISIONS.md — Catatan Keputusan Desain & Evaluasi AI (`kepl-pl-541582`)

## 1. Normalisasi `sku` Sebelum Validasi Unik (Bukan Hanya di Model Mutator)
- **Keputusan**: Normalisasi `trim()` + `strtoupper()` dilakukan di `ProdukController::normalizeSku()` pada payload *sebelum* `Validator::make(..., Rule::unique('produks', 'sku'))` dijalankan.
- **Alasan**: Pada SQLite (lingkungan PHPUnit/CI), pembandingan string pada indeks `UNIQUE` bersifat *case-sensitive* secara bawaan. Jika normalisasi baru dilakukan di *model mutator* setelah validasi, input `"mou-pro-01"` akan lolos validasi saat `"MOU-PRO-01"` sudah ada, lalu meledak sebagai `500 UniqueConstraintViolationException` alih-alih `422`. Dengan normalisasi sebelum validasi, perilaku SQLite dan MariaDB menjadi 100% konsisten.

## 2. Validasi Lintas Kolom `stok == 0` dan `diskon_persen > 0` pada `update()`
- **Keputusan**: Menggunakan `$validator->after(...)` yang menghitung `$effectiveStok` dan `$effectiveDiskon` (menggabungkan nilai baru di request dengan nilai lama di `$produk`).
- **Alasan**: Saat klien mengirim `PUT /api/produk/{id}` hanya dengan `{"stok": 0}` tanpa mengirim field `diskon_persen`, validasi field tunggal tidak akan mendeteksi bahwa produk tersebut masih memiliki `diskon_persen = 25`. Menggunakan nilai efektif memastikan invarian bisnis tetap terjaga bahkan pada pembaruan parsial.

## 3. Penempatan Route `/api/produk/promo` Sebelum `Route::apiResource`
- **Keputusan**: `Route::get('/produk/promo', [ProdukController::class, 'promo'])` didaftarkan tepat sebelum `Route::apiResource('produk', ProdukController::class)`.
- **Alasan**: Jika diletakkan setelah `apiResource`, Laravel akan mencocokkan segmen `"promo"` sebagai parameter `{produk}` pada `show(Produk $produk)` dan mengembalikan `404 ModelNotFoundException`.

## 4. Temuan & Perbaikan Urutan Timestamp Migrasi (Koreksi Nyata Saat Uji MERAH)
- **Temuan**: Saat menjalankan tes tahap MERAH pertama kali, `RefreshDatabase` memunculkan `QueryException: no such table: produks` karena file migrasi awal diberi prefix `2026_04_15_000001`, lebih awal daripada migrasi bawaan repositori `2026_10_20_000000_create_produks_table.php`.
- **Perbaikan**: Migrasi dipindahkan ke `2026_12_13_000001_add_sku_and_diskon_persen_to_produks_table.php` (commit `49bd688`), kemudian seluruh 7 tes diverifikasi gagal murni pada aturan bisnis yang belum diimplementasikan sebelum kode ditulis.

## 5. Kompatibilitas `CHECK` Constraint SQLite & MariaDB 11.4
- **Keputusan**: Menambahkan `diskon_persen` dengan `ALTER TABLE produks ADD COLUMN diskon_persen INTEGER NOT NULL DEFAULT 0 CHECK (diskon_persen >= 0 AND diskon_persen <= 80)`.
- **Alasan**: Sintaks inline `CHECK` tersebut valid dan ditegakkan langsung oleh mesin SQLite 3 (PHPUnit/CI) maupun MariaDB 11.4 (Docker produksi).
