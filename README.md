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

Akun dev dibuat oleh seeder saat `php artisan migrate:fresh --seed` (`AdminUserSeeder` + `DemoSeeder`):

| Peran     | Email                    | Password   |
| --------- | ------------------------ | ---------- |
| Admin     | `admin@futsalbook.test`  | `password` |
| Pelanggan | `budi@futsalbook.test`   | `password` |
| Pelanggan | `siti@futsalbook.test`   | `password` |

`DemoSeeder` juga mengisi 3 lapangan aktif (08:00–23:00, tarif kerja/akhir pekan), booking contoh untuk **setiap** status beserta payment-nya, dan satu bukti transfer contoh — cukup untuk presentasi/demo. Kredensial di atas hanya untuk lingkungan dev.

## URL Akses

| Layanan    | URL / Port                              |
| ---------- | --------------------------------------- |
| Aplikasi   | http://localhost:8000                   |
| Mailpit    | http://localhost:8025 (SMTP: 1025)      |
| Vite (dev) | http://localhost:5173                   |
| MySQL      | localhost:3307                          |

## Kredensial Dev

| Peran        | Database         | User       | Password    |
| ------------ | ---------------- | ---------- | ----------- |
| Aplikasi     | `rpl`            | `root`     | `secret`    |
| Database tes | `futsalbook_test` | `futsalbook` | `futsalbook` |

Database tes `futsalbook_test` dibuat otomatis oleh `docker/entrypoint-initdb.d/init-test.sql` saat volume MySQL **baru** dibuat (grant khusus DB tes). Pada volume lama, buat manual:

```bash
docker compose exec db mysql -uroot -psecret -e "CREATE DATABASE IF NOT EXISTS futsalbook_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'futsalbook'@'%' IDENTIFIED BY 'futsalbook'; GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE VIEW, SHOW VIEW, CREATE ROUTINE, ALTER ROUTINE, TRIGGER, LOCK TABLES, CREATE TEMPORARY TABLES, EXECUTE ON futsalbook_test.* TO 'futsalbook'@'%';"
```

## Perintah Keseharian

Perintah yang menyentuh database dijalankan di dalam container:

```bash
docker compose exec app composer test                        # suite Pest (MySQL test DB)
docker compose exec app composer lint                        # Pint (cek formatting)
docker compose exec app composer lint:fix                    # Pint (perbaiki otomatis)
docker compose exec app composer analyse                     # Larastan / PHPStan
docker compose exec app php artisan migrate                   # migrasi DB dev
docker compose exec app php artisan …                         # artisan lainnya
docker compose exec app bash                                  # shell masuk container app
docker compose exec db mysql -uroot -psecret rpl             # CLI MySQL
```

Perintah mutu tanpa database bisa dijalankan di host (butuh PHP 8.3+ sesuai `composer.json`); tanpa PHP di host, gunakan perintah `docker compose exec app composer …` di atas:

```bash
npm run build          # bangun aset frontend
```

## Layanan Docker Compose

| Service     | Gambar / Basis         | Fungsi                                        |
| ----------- | ---------------------- | --------------------------------------------- |
| `app`       | php:8.3-cli            | Aplikasi Laravel (`artisan serve` di :8000)   |
| `scheduler` | php:8.3-cli            | Loop `artisan schedule:run` tiap 60 detik     |
| `queue`     | php:8.3-cli            | Worker `artisan queue:work --tries=3` (driver database) |
| `mailpit`   | axllent/mailpit        | SMTP dev di 1025, UI di 8025                  |
| `node`      | node:22                | Vite dev server di :5173                      |
| `db`        | mysql:8                | MySQL dev di :3307 (root/secret); inisialisasi DB tes lewat `docker/entrypoint-initdb.d` |

## Troubleshooting

- **Queue berhenti sebelum migrasi jalan**: `queue:work` mati kalau dijalankan sebelum `migrate` (tabel jobs/cache belum ada di database kosong). Service `queue` memakai `restart: unless-stopped`, jadi otomatis pulih begitu migrasi selesai; bila perlu nyalakan manual: `docker compose up -d queue`.
- **Suite tes gagal koneksi/akses**: buat database tes + grant (bagian Kredensial Dev) dan pastikan container sedang berjalan (`docker compose ps`).
- **Database tes tidak ada pada volume lama**: `init-test.sql` hanya dijalankan MySQL saat volume **baru**; pada volume lama buat manual (bagian Kredensial Dev).
