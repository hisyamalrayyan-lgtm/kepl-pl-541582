# Plan Implementasi — Kode SKU Unik & Diskon Promo Terkendali (`kepl-pl-541582`)

| Langkah | Deskripsi Atomik | Status | Commit |
| :---: | :--- | :---: | :---: |
| 1 | Susun `PRD.md` (aturan bisnis & AC) dan `AGENTS.md` | Selesai | `64a3bfb` |
| 2 | Susun `erd.md` dan buat migrasi `sku` (`UNIQUE`) + `diskon_persen` (`CHECK 0..80`) | Selesai | `3cf032e` |
| 3 | Susun kontrak `openapi.yaml` (200/201/401/404/422) | Selesai | `55c3c21` |
| 4 | Commit tes fitur `ProdukPromoSkuTest.php` sebelum kode implementasi (**MERAH**) | Pending | - |
| 5 | Implementasi model `Produk`, `ProdukController`, route `/api/produk/promo`, dan UI `ProdukView.vue` hingga semua tes **HIJAU** | Pending | - |
| 6 | Lengkapi `DECISIONS.md`, `PENJELASAN_KODE.md`, verifikasi build & live UI 422, lalu buka PR ke `dev` | Pending | - |
