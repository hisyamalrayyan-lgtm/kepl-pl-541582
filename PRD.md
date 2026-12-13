# PRD — Fitur Kode SKU Unik & Diskon Promo Terkendali (`kepl-pl-541582`)

## 1. Masalah & Tujuan
Pada sistem **Katalog Produk dan Inventaris** saat ini, dua produk dengan kode inventaris berbeda tidak dapat dibedakan secara unik selain berdasarkan ID auto-increment, dan pengelola gudang belum dapat mengatur diskon promo secara terkendali. Tanpa batasan di tingkat aplikasi dan basis data, input SKU rentan duplikasi beda kapitalisasi (misalnya `kb-001` vs `KB-001`), diskon dapat melampaui batas wajar (> 80%), atau diskon promo bisa aktif pada barang yang stoknya sudah habis (`stok = 0`).

Tujuan fitur ini adalah menambahkan identitas **Kode SKU Unik (`sku`)** dan **Diskon Promo Terkendali (`diskon_persen`)** beserta kalkulasi **`harga_akhir`** dan endpoint daftar promo aktif (`GET /api/produk/promo`) agar integritas data katalog terjaga di API, basis data, maupun antarmuka Vue.

## 2. Pengguna & Alur Utama
- **Admin / Staf Inventaris (terautentikasi Sanctum)**:
  1. Menambah atau mengubah produk dengan `sku` opsional (otomatis dinormalisasi `trim` + huruf kapital, maksimal 32 karakter, wajib unik) dan `diskon_persen` (`0`–`80`, default `0`).
  2. Melihat harga normal, persentase diskon, dan `harga_akhir` yang dihitung otomatis di tabel Katalog Produk.
  3. Memfilter daftar produk yang sedang promo aktif melalui tombol filter atau endpoint `GET /api/produk/promo`.
  4. Menerima pesan galat `HTTP 422` yang spesifik ketika memasukkan SKU duplikat, diskon di luar rentang `0–80`, atau diskon `> 0` pada produk berstok `0`.

## 3. Aturan Bisnis & Kriteria Penerimaan (Acceptance Criteria)
1. **Normalisasi & Keunikan SKU**: `sku` (jika diisi) di-`trim` dan diubah ke huruf kapital sebelum validasi/simpan. Mengirim `POST /api/produk` atau `PUT /api/produk/{id}` dengan `sku` yang sudah dipakai produk lain (meski beda kapitalisasi, mis. `"mou-01"` saat `"MOU-01"` ada) **wajib ditolak `422`** (dan dilindungi indeks `UNIQUE` di DB).
2. **Batas Diskon 0%–80%**: `diskon_persen` berupa bilangan bulat `0..80`. Nilai negatif atau `> 80` (mis. `85`) **wajib ditolak `422`** (dan dilindungi `CHECK (diskon_persen >= 0 AND diskon_persen <= 80)` di DB).
3. **Larangan Diskon saat Stok Kosong**: Jika `stok == 0` dan `diskon_persen > 0`, permintaan `POST` maupun `PUT` (termasuk pembaruan yang menurunkan `stok` menjadi `0` saat `diskon_persen` masih `> 0`) **wajib ditolak `422`**.
4. **Kalkulasi `harga_akhir` Otomatis**: Respons JSON produk selalu menyertakan `harga_akhir = round(harga * (100 - diskon_persen) / 100, 2)`.
5. **Endpoint Promo Aktif**: `GET /api/produk/promo` (memerlukan token Sanctum; tanpa token `401`) hanya mengembalikan produk dengan `diskon_persen > 0` dan `stok > 0`, terurut dari `diskon_persen` tertinggi.

## 4. Batasan & Di Luar Cakupan (Out of Scope)
- Tidak mencakup masa berlaku diskon berbasis tanggal (`promo_start`/`promo_end`), kode kupon, atau transaksi keranjang belanja.
- Migrasi wajib kompatibel penuh dengan **SQLite in-memory** (PHPUnit/CI) dan **MariaDB 11.4** (Docker produksi).
