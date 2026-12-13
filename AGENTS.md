# AGENTS.md — Panduan Kontributor & Agen AI (`kepl-pl-541582`)

## Ringkasan Arsitektur
- **Domain**: Katalog Produk dan Inventaris (`produks`, `tugas`, `users`).
- **Backend (`backend/`)**: Laravel 13 (PHP 8.4), Sanctum token auth, FrankenPHP (`dunglas/frankenphp:1.4.4-php8.4-alpine`, port `8000`). Pengujian otomatis memakai SQLite in-memory (`phpunit.xml`), sedangkan Docker produksi memakai MariaDB 11.4 (`db`).
- **Frontend (`frontend/`)**: Vue 3 + Vite + Axios + Vitest, dibangun multi-stage ke Nginx (port host `3000`, reverse proxy `/api/` ke `backend:8000`).

## Perintah Penting
- Tes backend (PHP 8.4): `cd backend && php artisan test` (atau via container `composer:2.8` jika PHP host < 8.4)
- Tes & build frontend: `cd frontend && npm run test && npm run build`
- Stack lokal: `docker compose up -d --build`

## Aturan Wajib
1. Dilarang meng-commit `.env`, password, token, atau `APP_KEY`.
2. Dilarang push langsung ke `main` atau `dev`; gunakan branch fitur (`feat/*`) dan buka Pull Request ke `dev`.
3. Wajib menerapkan alur **Spec-First & Test-First**: `PRD.md` → `erd.md` + migrasi → `openapi.yaml` → `plan.md` → commit tes (MERAH) → commit kode implementasi (HIJAU).
4. Semua migrasi dan constraint (`UNIQUE`, `CHECK`) wajib kompatibel dengan **SQLite** maupun **MariaDB 11.4**.
