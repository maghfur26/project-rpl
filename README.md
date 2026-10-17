# FutsalBook

Sistem informasi booking lapangan futsal berbasis web — Laravel 13 + Breeze (Blade), MySQL 8, antarmuka Bahasa Indonesia.

Kualitas kode ditopang oleh **Pest** (pengujian), **Pint** (formatting), dan **Larastan level 6** (static analysis), semuanya terpasang sebagai dependensi dev Composer.

## Persyaratan

- Docker + Docker Compose
- Node.js + npm (untuk membangun aset frontend)
- Opsional: PHP 8.3+ di host (hanya untuk `php artisan key:generate` lokal)

## Setup Pertama Kali

```bash
cp .env.example .env
php artisan key:generate                 # PHP 8.3+ di host
docker compose up -d --build
npm install && npm run build
docker compose exec app php artisan migrate
```

Tanpa PHP di host, generate APP_KEY di dalam container setelah gambar dibangun:

```bash
docker compose build
docker compose run --rm --no-deps app php artisan key:generate
```

Akun admin untuk pengujian (seeder) **akan datang di task berikutnya**.

## URL Akses

| Layanan   | URL / Port                              |
| --------- | --------------------------------------- |
| Aplikasi  | http://localhost:8080                   |
| Mailpit   | http://localhost:8025 (SMTP: 1025)      |
| MySQL     | localhost:3306                          |

## Kredensial Dev

| Peran        | Database       | User       | Password    |
| ------------ | -------------- | ---------- | ----------- |
| Aplikasi     | `futsalbook`   | `futsalbook` | `futsalbook` |
| Root MySQL   | —              | `root`     | `futsalbook` |

Database tes `futsalbook_test` dibuat terpisah dan hanya dipakai oleh suite pengujian (lihat `phpunit.xml`).

```bash
docker compose exec db mysql -uroot -pfutsalbook -e "CREATE DATABASE IF NOT EXISTS futsalbook_test; GRANT ALL PRIVILEGES ON futsalbook_test.* TO 'futsalbook'@'%'; FLUSH PRIVILEGES;"
```

## Perintah Keseharian

Perintah yang menyentuh database dijalankan di dalam container:

```bash
docker compose exec app composer test                        # suite Pest (MySQL test DB)
docker compose exec app php artisan migrate                   # migrasi DB dev
docker compose exec app php artisan …                         # artisan lainnya
docker compose exec app bash                                  # shell masuk container app
docker compose exec db mysql -ufutsalbook -pfutsalbook futsalbook   # CLI MySQL
```

Perintah mutu tanpa database bisa dijalankan di host:

```bash
composer lint          # Pint (cek formatting)
composer lint:fix      # Pint (perbaiki otomatis)
composer analyse       # Larastan / PHPStan
npm run build          # bangun aset frontend
```

## Layanan Docker Compose

| Service     | Gambar / Basis         | Fungsi                                        |
| ----------- | ---------------------- | --------------------------------------------- |
| `nginx`     | nginx:alpine           | HTTP di port 8080 → fastcgi ke `app:9000`     |
| `app`       | php:8.3-fpm            | Aplikasi Laravel (php-fpm)                    |
| `scheduler` | php:8.3-fpm            | Loop `artisan schedule:run` tiap 60 detik     |
| `queue`     | php:8.3-fpm            | Worker `artisan queue:work` (driver database) |
| `db`        | mysql:8                | MySQL dev, healthcheck `mysqladmin ping`      |
| `mailpit`   | axllent/mailpit        | SMTP dev di 1025, UI di 8025                  |

## Troubleshooting

- **Halaman 500 terkait permission**: worker php-fpm berjalan sebagai `www-data`; pastikan `storage/` dan `bootstrap/cache/` dapat ditulis: `chmod -R 777 storage bootstrap/cache`.
- **Scheduler/queue mati**: pastikan `.env` sudah ada dan punya `APP_KEY` sebelum `docker compose up -d`, lalu `docker compose up -d scheduler queue`.
- **Suite tes gagal koneksi/akses**: buat database tes + grant (bagian Kredensial Dev) dan pastikan container sedang berjalan (`docker compose ps`).
- **Unggahan ditolak**: batas unggahan 3 MB (PHP `upload_max_filesize` + nginx `client_max_body_size`).
