# ERD — Perubahan Skema Basis Data (`produks`)

## Diagram Entitas-Relasi (Mermaid)
```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }

    produks {
        bigint id PK
        string sku UK "nullable, max 32, uppercase trimmed"
        string nama "max 255"
        string kategori "max 100"
        decimal harga "12,2"
        integer stok "unsigned"
        tinyint diskon_persen "default 0, CHECK 0..80"
        text deskripsi "nullable"
        timestamp created_at
        timestamp updated_at
    }

    personal_access_tokens {
        bigint id PK
        bigint tokenable_id FK
        string name
        string token UK
    }

    users ||--o{ personal_access_tokens : "memiliki token Sanctum"
```

## Detail Perubahan Kolom & Constraint pada `produks`
| Kolom | Tipe | Null | Default | Constraint & Invarian |
| :--- | :--- | :--- | :--- | :--- |
| `sku` | `VARCHAR(32)` | Ya (`NULL`) | `NULL` | `UNIQUE` (`produks_sku_unique`); dinormalisasi `trim` + huruf kapital di aplikasi |
| `diskon_persen` | `TINYINT UNSIGNED` / `INTEGER` | Tidak | `0` | `CHECK (diskon_persen >= 0 AND diskon_persen <= 80)` |

## Kompatibilitas SQLite (PHPUnit) & MariaDB 11.4 (Produksi)
- Penambahan kolom `diskon_persen` dengan inline `CHECK (diskon_persen >= 0 AND diskon_persen <= 80)` dieksekusi melalui `DB::statement` yang valid baik pada SQLite 3 maupun MariaDB 11.4 (karena MariaDB 10.2.1+ menegakkan constraint `CHECK`).
- Indeks unik `sku` dibuat melalui `$table->string('sku', 32)->nullable()->unique();` dan pada `down()` indeks unik dihapus terlebih dahulu sebelum `dropColumn`.
