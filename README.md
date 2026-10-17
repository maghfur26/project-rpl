# FutsalBook

Sistem informasi booking lapangan futsal berbasis web — Laravel 13 + Breeze (Blade), MySQL 8, antarmuka Bahasa Indonesia.

Kualitas kode ditopang oleh **Pest** (pengujian), **Pint** (formatting), dan **Larastan level 6** (static analysis), semuanya terpasang sebagai dependensi dev Composer.

## Persyaratan

- Docker + Docker Compose
- Node.js + npm (untuk membangun aset frontend)
- PHP 8.3 + Composer di host untuk setup lokal (`key:generate`) dan perintah mutu (`composer lint`, `composer analyse`) — binari `php` di PATH harus 8.3+ (di mesin dengan PHP default lebih tua, gunakan `php8.3 artisan …`). Tanpa PHP di host, lihat alternatif container di bawah.

## Setup Pertama Kali

```bash
cp .env.example .env
php8.3 artisan key:generate             # butuh PHP 8.3+; ganti `php8.3` dengan `php` bila PATH sudah 8.3
docker compose up -d --build
npm install && npm run build
docker compose exec app php artisan migrate
```

Tanpa PHP di host, generate APP_KEY di dalam container setelah gambar dibangun:

```bash
docker compose build
docker compose run --rm --no-deps app php artisan key:generate
```

Akun admin untuk pengujian dibuat oleh seeder (`AdminUserSeeder`) saat `php artisan migrate:fresh --seed`:

| Peran  | Email                   | Password   |
| ------ | ----------------------- | ---------- |
| Admin  | `admin@futsalbook.test` | `password` |

Kredensial di atas hanya untuk lingkungan dev.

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

Perintah mutu tanpa database bisa dijalankan di host (butuh PHP 8.3+ sesuai `composer.json`):

```bash
composer lint          # Pint (cek formatting)
composer lint:fix      # Pint (perbaiki otomatis)
composer analyse       # Larastan / PHPStan
npm run build          # bangun aset frontend
```

Alternatif tanpa PHP di host — lint/analyse di dalam container:

```bash
docker compose exec app composer lint
docker compose exec app composer analyse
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
- **Queue berhenti sebelum migrasi jalan**: `queue:work` mati kalau dijalankan sebelum `migrate` (tabel jobs/cache belum ada di database kosong). Service `queue` memakai `restart: unless-stopped`, jadi otomatis pulih begitu migrasi selesai; bila perlu nyalakan manual: `docker compose up -d queue`.
- **Suite tes gagal koneksi/akses**: buat database tes + grant (bagian Kredensial Dev) dan pastikan container sedang berjalan (`docker compose ps`).
- **Unggahan ditolak**: batas unggahan 3 MB (PHP `upload_max_filesize` + nginx `client_max_body_size`).
