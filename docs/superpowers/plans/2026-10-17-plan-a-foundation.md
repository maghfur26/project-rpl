# Plan A — Foundation: Scaffold, Docker, Skema DB, Autentikasi & RBAC

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** FutsalBook berjalan di Docker (6 service) dengan skema database lengkap, autentikasi Breeze berbahasa Indonesia, RBAC admin, serta tooling lint/analisis/test — fondasi yang dipakai semua plan berikutnya.

**Architecture:** Monolith Laravel 13 di root repo; Breeze Blade + Tailwind; command PHP dijalankan di dua tempat sesuai kebutuhan (host untuk tanpa-DB, container `app` untuk yang butuh MySQL); skema tabel persis spec §5; RBAC lewat middleware alias `role`.

**Tech Stack:** Laravel 13.x (skeleton v13.11, PHP ^8.3), Breeze 2.4 (blade), Tailwind via Vite, Pest 5, Pint, Larastan, MySQL 8, Docker Compose (nginx, app php:8.3-fpm, scheduler, queue, db, mailpit), Mailpit.

**Spec:** `docs/superpowers/specs/2026-10-17-futsalbook-design.md` (plan berasal dari spec — baca keduanya)

**Rencana lanjutan:** plan ini sub-proyek pertama dari 4. Plan berikutnya ditulis setelah plan ini selesai: **B — Booking Domain** (pricing, slot grid, mesin status, booking service + lock, expiry, UI booking), **C — Pembayaran & Admin** (manual, Midtrans, halaman admin), **D — Notifikasi, Laporan, F-15/16/17, Seeding**.

## Global Constraints

- PHP `^8.3`; Laravel **13.x** (bila ada blocker kompatibilitas nyata → fallback Laravel 12, HENTIKAN dan laporkan ke user sebelum lanjut); MySQL 8; queue driver `database`.
- **Lokasi perintah:** host (`php8.3`, `composer`, `npm`, `git`) hanya untuk hal tanpa-DB (install, scaffold, pint, phpstan, build aset); **semua perintah yang menyentuh MySQL** → `docker compose exec app <perintah>`.
- Semua pesan UI, label, dan pesan validasi berbahasa **Indonesia**.
- `APP_TIMEZONE=Asia/Jakarta`; format rupiah `Rp 75.000`.
- `users.role` hanya `pelanggan` | `admin` (tanpa `pemilik`); tanpa verifikasi email registrasi.
- Kolom users: `nama` (bukan `name`), `email`, `no_hp`, `password_hash` — spec §5.1.
- Unggahan maks 2 MB (konfigurasi `upload_max_filesize=3M` sudah dipasang di Task 2).
- Struktur: domain di `app/Domain/*`, enum di `app/Enums/*`, admin di `app/Http/Controllers/Admin/*`, view `resources/views/{pelanggan,admin}/*` (spec §4.1).
- `.env` tidak pernah di-commit; commit konvensional bertahap.
- **Gerbang mutu tiap task:** `composer lint` (host) + `composer analyse` (host) + `docker compose exec app composer test` (container) harus lulus sebelum commit.

## Review Focus

Lima hal yang paling mungkin merusak software bila lolos dari Plan A (spec diam soal ini, tapi konsekuensinya menyebar ke semua plan):

1. **`no_hp` menerima sampah** ("abc", "0812", angka kepanjangan) → test `register_requires_valid_indonesian_phone` (Task 6): 3 sampah ditolak, 2 format benar diterima; regex pin `^(08|628)[0-9]{7,12}$`.
2. **Pelanggan bisa membuka area admin** (TC-06) → test `pelanggan_cannot_access_admin_pages` + `admin_can_access_admin_dashboard` (Task 6): 403 vs 200.
3. **Akun `nonaktif` tetap bisa login** → test `inactive_user_cannot_login` (Task 6) dengan pesan "Akun Anda tidak aktif."
4. **Baris duplikat `operating_hours`/`pricing`** (merusak hitungan slot & tarif di Plan B) → test unik `operating_hours` per (field, hari) dan CHECK rentang waktu (Task 3).
5. **Migrasi/seed tidak bisa dijalankan bersih** (urutan FK, kolom `name` bawaan skeleton vs `nama` spec) → test/verifikasi `migrate:fresh --seed` sukses + test bahwa `User` factory memakai `nama` (Task 3 & 6).

---

## File Structure (Plan A)

```
Dockerfile, docker-compose.yml, docker/nginx.conf, docker/php.ini   # Task 2
README.md                                                           # Task 2 (cara menjalankan)
phpstan.neon, composer.json (scripts)                               # Task 1
database/migrations/                                                # Task 3–5
  …add_profile_fields_to_users…  (nama/no_hp/role/status — kolom name bawaan DIGANTI)
  …create_fields_table, …create_operating_hours_table, …create_pricing_table
  …create_bookings_table, …create_payments_table, …create_blocked_slots_table
  …create_promos_table, …create_reviews_table, …create_notifications_table, …create_activity_logs_table
app/Enums/{AktifStatus,DayType,BookingStatus,PaymentStatus,PaymentMethod,BookingSource,PromoType,ReviewRating}.php
app/Models/{User,Field,OperatingHour,Pricing,Booking,Payment,BlockedSlot,Promo,Review,InAppNotification,ActivityLog}.php
database/factories/*Factory.php + FieldFactory::withOperatingHours()
app/Http/Middleware/RoleMiddleware.php  ·  bootstrap/app.php (alias `role`)
app/Http/Requests/RegisterRequest.php   ·  app/Http/Controllers/Auth/RegisteredUserController.php (dipublish Breeze)
app/Http/Controllers/Admin/DashboardController.php  ·  resources/views/admin/dashboard.blade.php
database/seeders/AdminUserSeeder.php
tests/Feature/{CoreSchemaTest,BookingSchemaTest,ExtraSchemaTest,AuthTest}.php
```

---

### Task 1: Scaffold Laravel 13 + Breeze + Pest + Pint + Larastan

**Files:**
- Create: seluruh skeleton Laravel di root repo (tanpa menimpa `docs/`, PDF, `.git`, `.gitignore` yang sudah ada — merge)
- Modify: `composer.json` (scripts), `.gitignore` (merge baris skeleton)
- Create: `phpstan.neon`, `tests/Pest.php` (via generator)

**Interfaces:**
- Produces: skrip `composer lint` (=`pint --test`), `composer lint:fix` (=`pint`), `composer test` (=`pest`), `composer analyse` (=`phpstan analyse`); binary host `php8.3` dipakai untuk semua artisan tanpa-DB.

- [ ] **Step 1: Buat skeleton Laravel 13**

```bash
composer create-project laravel/laravel /tmp/opencode/futsalbook-skeleton "13.*"
```
Expected: sukses, `laravel/framework` 13.x terpasang.

- [ ] **Step 2: Salin ke root repo tanpa menimpa berkas yang ada**

```bash
rsync -a --exclude=.git --exclude=.gitignore /tmp/opencode/futsalbook-skeleton/ ./
```
Lalu gabungkan isi `.gitignore` skeleton ke `.gitignore` repo (tambahkan baris yang belum ada, mis. `/public/storage`, `/public/hot`).

- [ ] **Step 3: Pasang Breeze**

```bash
composer require laravel/breeze --dev
php8.3 artisan breeze:install blade --no-interaction
```
Verifikasi: `routes/auth.php` **tidak** berisi route `email/verify`. Bila ada, hapus route verifikasi + middleware `verified` di route tersebut (spec: tanpa verifikasi email).

- [ ] **Step 4: Pasang Pest**

```bash
composer require pestphp/pest pestphp/pest-plugin-laravel --dev --with-all-dependencies
php8.3 artisan pest:install
```
Verifikasi: `tests/Pest.php` ada dan memuat `pest()` + `uses(Tests\TestCase::class)`.

- [ ] **Step 5: Pasang Larastan + skrip composer**

Tambahkan `composer require larastan/larastan --dev`, buat `phpstan.neon`:

```neon
includes: [vendor/larastan/larastan/extension.neon]
parameters:
    level: 6
    paths: [app, database, routes]
    tmpDir: storage/framework/sets
```
Tambahkan ke `composer.json` `"scripts"`: `lint`, `lint:fix`, `test`, `analyse` sesuai Global Constraints.

- [ ] **Step 6: Verifikasi perintah mutu**

```bash
composer lint:fix && composer lint     # Expected: lulus (0 file issues)
composer analyse                        # Expected: 0 errors
composer test                           # Expected: PASS (test skeleton)
```

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "chore: scaffold Laravel 13 + Breeze Blade + Pest + Pint + Larastan"
```

---

### Task 2: Docker Compose 6 service, .env, README

**Files:**
- Create: `Dockerfile`, `docker-compose.yml`, `docker/nginx.conf`, `docker/php.ini`, `README.md`
- Modify: `.env.example` (nilai default), buat `.env` lokal (tidak di-commit), `phpunit.xml` (DB test MySQL)

**Interfaces:**
- Produces: host port **8080** (HTTP app), **8025** (Mailpit UI), **1025** (Mailpit SMTP), **3306** (MySQL). Kredensial dev: DB `futsalbook` / user `futsalbook` / password `futsalbook`, root password `futsalbook`. DB test: `futsalbook_test`.
- Perintah kemudian hari: `docker compose exec app php artisan …`, `docker compose exec app composer test`, `docker compose exec db mysql -ufutsalbook -pfutsalbook futsalbook`.

- [ ] **Step 1: Tulis `Dockerfile` (php:8.3-fpm)**

Wajib memasang ekstensi: `pdo_mysql`, `mysqli`, `gd`, `mbstring`, `zip`, `intl`, `opcache`, `pcntl` + Composer 2 (copy dari image `composer:2`). Salin `docker/php.ini` (isi: `upload_max_filesize=3M`, `post_max_size=3M`, `memory_limit=256M`).

- [ ] **Step 2: Tulis `docker-compose.yml` — 6 service**

`nginx` (nginx:alpine, `8080:80`, mount `./:/var/www/html:ro`, config `docker/nginx.conf`: root `/var/www/html/public`, `client_max_body_size 3m`, fastcgi ke `app:9000`), `app` (build Dockerfile, mount `./:/var/www/html`, `depends_on db`), `scheduler` (image sama, command loop `while true; do php artisan schedule:run; sleep 60; done`), `queue` (command `php artisan queue:work --tries=3 --sleep=3`), `db` (mysql:8, env DB futsalbook/futsalbook + root password, healthcheck `mysqladmin ping`, volume), `mailpit` (`8025:8080`, `1025:1025`).

- [ ] **Step 3: Isi `.env` & `.env.example`**

Pin: `APP_URL=http://localhost:8080`, `DB_HOST=db`, `DB_DATABASE=futsalbook`, `DB_USERNAME=futsalbook`, `DB_PASSWORD=futsalbook`, `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, `QUEUE_CONNECTION=database`, `APP_TIMEZONE=Asia/Jakarta`.
Juga: (a) `phpunit.xml` → `<env name="DB_CONNECTION" value="mysql"/>` dan `<env name="DB_DATABASE" value="futsalbook_test"/>`; (b) `tests/Pest.php` → tambahkan `uses(Illuminate\Foundation\Testing\RefreshDatabase::class)->in('Feature');` (semua test feature memakai MySQL test, sesuai spec §13).

- [ ] **Step 4: Aset & kunci aplikasi (host)**

```bash
npm install && npm run build
php8.3 artisan key:generate
```

- [ ] **Step 5: Nyalakan & buktikan jalan**

```bash
docker compose up -d --build
curl -fsS -o /dev/null -w "%{http_code}" http://localhost:8080        # Expected: 200
docker compose exec app php artisan migrate                            # Expected: sukses (koneksi MySQL OK)
docker compose exec db mysql -uroot -pfutsalbook -e "CREATE DATABASE IF NOT EXISTS futsalbook_test"
docker compose exec app composer test                                  # Expected: PASS
```

- [ ] **Step 6: Tulis `README.md`**

Isi minimal: cara start (`docker compose up -d --build`, `npm run build`, `migrate`), perintah mutu (`composer lint`, `composer analyse`, `docker compose exec app composer test`), kredensial dev, URL (8080 / Mailpit 8025).

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "chore: docker compose (nginx, php-fpm, mysql, scheduler, queue, mailpit) + README"
```

---

### Task 3: Migrasi & model inti (users, fields, operating_hours, pricing)

**Files:**
- Create: `database/migrations/xxxx_add_profile_fields_to_users_table.php`, `xxxx_create_fields_table.php`, `xxxx_create_operating_hours_table.php`, `xxxx_create_pricing_table.php`
- Modify: migrasi bawaan `create_users_table` (**ganti kolom `name` → `nama`**), `app/Models/User.php`, `database/factories/UserFactory.php`
- Create: `app/Models/{Field,OperatingHour,Pricing}.php`, `app/Enums/{AktifStatus,DayType}.php`, `database/factories/{FieldFactory,OperatingHourFactory,PricingFactory}.php`
- Test: `tests/Feature/CoreSchemaTest.php`

**Interfaces:**
- Produces: enum `App\Enums\AktifStatus {Aktif='aktif', Nonaktif='nonaktif'}` (dipakai users, fields, promos), `App\Enums\DayType {Kerja='kerja', AkhirPekan='akhir_pekan'}`. Relasi: `Field::operatingHours()`, `Field::pricing()`, `Field::bookings()`. Factory: `Field::factory()->withOperatingHours()->create()` membuat 7 baris jam (1–7); **`User::factory()->admin()`** (state role=admin — dipakai Task 6).

- [ ] **Step 1: Tulis test yang gagal — `tests/Feature/CoreSchemaTest.php`**

```php
<?php

use App\Enums\AktifStatus;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates_user_with_indonesian_columns_and_pelanggan_default', function () {
    $user = User::factory()->create();
    expect($user->nama)->not->toBeEmpty()
        ->and($user->no_hp)->toMatch('/^(08|628)[0-9]{7,12}$/')
        ->and($user->role->value)->toBe('pelanggan')
        ->and($user->status)->toBe(AktifStatus::Aktif);
});

it('enforces_unique_operating_hours_per_field_per_day', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => $field->operatingHours()->create(['hari' => 1, 'jam_buka' => '08:00', 'jam_tutup' => '22:00']))
        ->toThrow(QueryException::class);
});

it('creates_seven_operating_hours_rows_via_factory', function () {
    expect(Field::factory()->withOperatingHours()->create()->operatingHours)->toHaveCount(7);
});

it('rejects_pricing_with_inverted_time_range', function () {
    $field = Field::factory()->create();
    expect(fn () => \App\Models\Pricing::factory()->for($field)->create(['jam_mulai' => '20:00', 'jam_selesai' => '18:00']))
        ->toThrow(QueryException::class);
});

it('deactivates_field_without_deleting', function () {
    $field = Field::factory()->create(['status' => AktifStatus::Aktif]);
    $field->update(['status' => AktifStatus::Nonaktif]);
    $this->assertDatabaseHas('fields', ['id' => $field->id, 'status' => 'nonaktif']);
});
```

- [ ] **Step 2: Jalankan test — Expected: FAIL**

```bash
docker compose exec app php artisan test --filter=CoreSchemaTest
```
Expected: FAIL (kolom/tabel/enums belum ada).

- [ ] **Step 3: Implementasi skema & model**

- Edit migrasi users bawaan: `name` → `nama` (VARCHAR 100); tambah migrasi `no_hp` VARCHAR(20), `role` ENUM('pelanggan','admin') DEFAULT 'pelanggan', `status` ENUM('aktif','nonaktif') DEFAULT 'aktif'.
- `fields`: nama, jenis_lantai VARCHAR(50), deskripsi TEXT, foto VARCHAR(255) NULL, status; `operating_hours`: field_id FK cascade, hari TINYINT, jam_buka/jam_tutup TIME NULL, UNIQUE(field_id, hari); `pricing`: field_id FK, tipe_hari ENUM, jam_mulai/jam_selesai TIME, harga_per_jam INT UNSIGNED, **CHECK (jam_selesai > jam_mulai)**.
- Enums `AktifStatus`, `DayType`; model + `$fillable`/`$casts` (enum) + relasi; UserFactory memakai `nama`, `no_hp` valid, role default.
- FieldFactory: state `withOperatingHours()` membuat hari 1..7 (jam 08:00–22:00).

- [ ] **Step 4: Jalankan test — Expected: PASS**

```bash
docker compose exec app php artisan test --filter=CoreSchemaTest
```

- [ ] **Step 5: Mutu + Commit**

```bash
composer lint:fix && composer lint && composer analyse
git add -A && git commit -m "feat: skema users/fields/operating_hours/pricing + model & enum inti"
```

---

### Task 4: Migrasi & model bookings, payments, blocked_slots

**Files:**
- Create: `database/migrations/xxxx_create_{bookings,payments,blocked_slots}_table.php`
- Create: `app/Enums/{BookingStatus,PaymentStatus,PaymentMethod,BookingSource}.php`
- Create: `app/Models/{Booking,Payment,BlockedSlot}.php`, `database/factories/{BookingFactory,PaymentFactory,BlockedSlotFactory}.php`
- Test: `tests/Feature/BookingSchemaTest.php`

**Interfaces:**
- Produces (dipakai Plan B/C): enum `BookingStatus{MenungguPembayaran, MenungguVerifikasi, Dikonfirmasi, Selesai, Ditolak, Dibatalkan, Kedaluwarsa}` (value persis kolom ENUM spec §5.5), `PaymentStatus{BelumDibayar, MenungguVerifikasi, Lunas, Ditolak, Dikembalikan}`, `PaymentMethod{ManualTransfer, Midtrans}`, `BookingSource{Online, Manual}`. Relasi: `Booking::payments()`, `Booking::user()`, `Booking::field()`, `Payment::booking()`, `BlockedSlot::field()`, **`Field::blockedSlots()`**.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/BookingSchemaTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\QueryException;

it('generates_unique_kode_booking_matching_format', function () {
    $a = Booking::factory()->create();
    $b = Booking::factory()->create();
    expect($a->kode_booking)->toMatch('/^FB-\d{6}-[A-Z0-9]{4}$/')
        ->and($a->kode_booking)->not->toBe($b->kode_booking);
});

it('casts_booking_status_to_enum', function () {
    $booking = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    expect($booking->status)->toBeInstanceOf(BookingStatus::class)
        ->and($booking->status->value)->toBe('menunggu_pembayaran');
});

it('enforces_unique_payment_order_id', function () {
    $booking = Booking::factory()->create();
    Payment::factory()->for($booking)->create(['order_id' => 'FB-261017-AAAA-1']);
    expect(fn () => Payment::factory()->for($booking)->create(['order_id' => 'FB-261017-AAAA-1']))
        ->toThrow(QueryException::class);
});

it('rejects_booking_with_inverted_time_range', function () {
    expect(fn () => Booking::factory()->create(['jam_mulai' => '20:00', 'jam_selesai' => '19:00']))
        ->toThrow(QueryException::class);
});

it('relates_payment_and_blocked_slot_to_booking_domain', function () {
    $booking = Booking::factory()->create();
    expect($booking->payments)->toHaveCount(1)
        ->and($booking->field->blockedSlots())->toHaveClass(Illuminate\Database\Eloquent\Relations\HasMany::class);
});
```

Catatan: BookingFactory wajib mengisi `kode_booking` unik berformat `FB-{tanggal->format('ymd')}-{4 karakter acak kapital}` dan membuat 1 payment default (`status: belum_dibayar`).

- [ ] **Step 2: Jalankan — Expected: FAIL**

```bash
docker compose exec app php artisan test --filter=BookingSchemaTest
```

- [ ] **Step 3: Implementasi**

Migrasi sesuai spec §5.5–5.7 (termasuk index `(field_id, tanggal)`, `expired_at`, CHECK rentang jam, `payments.order_id` UNIQUE nullable, `blocked_slots` + `created_by`). Enum & model sesuai blok Interfaces.

- [ ] **Step 4: Jalankan — Expected: PASS** (perintah sama)

- [ ] **Step 5: Mutu + Commit**

```bash
composer lint:fix && composer lint && composer analyse
git add -A && git commit -m "feat: skema bookings/payments/blocked_slots + enum status"
```

---

### Task 5: Migrasi & model promos, reviews, notifications, activity_logs

**Files:**
- Create: `database/migrations/xxxx_create_{promos,reviews,notifications,activity_logs}_table.php`
- Create: `app/Enums/{PromoType,ReviewRating}.php`
- Create: `app/Models/{Promo,Review,InAppNotification,ActivityLog}.php` (`InAppNotification` memakai `$table = 'notifications'`), factories terkait
- Test: `tests/Feature/ExtraSchemaTest.php`

**Interfaces:**
- Produces (Plan D): enum `PromoType{Persen='persen', Nominal='nominal'}`, `ReviewRating` (int-backed 1..5, method `label()` mengembalikan "1"…"5"). `ActivityLog::record(user_id|null, string $aksi, array $detail)` — **statis**, dipakai semua aksi admin/mesin status nanti.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/ExtraSchemaTest.php`**

```php
<?php

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\InAppNotification;
use App\Models\Promo;
use App\Models\Review;
use Illuminate\Database\QueryException;

it('enforces_unique_promo_code_with_zero_initial_counter', function () {
    $promo = Promo::factory()->create();
    expect($promo->terpakai)->toBe(0)
        ->and(fn () => Promo::factory()->create(['kode' => $promo->kode]))->toThrow(QueryException::class);
});

it('allows_only_one_review_per_booking', function () {
    $booking = Booking::factory()->create();
    Review::factory()->for($booking)->create();
    expect(fn () => Review::factory()->for($booking)->create())->toThrow(QueryException::class);
});

it('creates_notification_with_dibaca_false', function () {
    $n = InAppNotification::factory()->create();
    expect($n->dibaca)->toBeFalse();
});

it('appends_activity_log_without_updated_at', function () {
    ActivityLog::record(null, 'tes.aksi', ['kunci' => 'nilai']);
    expect(ActivityLog::latest()->first()->aksi)->toBe('tes.aksi')
        ->and(ActivityLog::UPDATED_AT)->toBeNull();
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`docker compose exec app php artisan test --filter=ExtraSchemaTest`)

- [ ] **Step 3: Implementasi** — tabel persis spec §5.8–5.11 (`promos` semua kolom; `reviews` booking_id UNIQUE + rating CHECK 1..5; `notifications` tanpa morph (kita pakai `user_id`); `activity_logs` `created_at` saja, `detail` JSON).

- [ ] **Step 4: Jalankan — Expected: PASS**

- [ ] **Step 5: Mutu + Commit**

```bash
composer lint:fix && composer lint && composer analyse
git add -A && git commit -m "feat: skema promos/reviews/notifications/activity_logs"
```

---

### Task 6: Autentikasi Indonesia + RBAC + Admin skeleton + Seeder

**Files:**
- Create: `app/Http/Requests/RegisterRequest.php`, `app/Http/Middleware/RoleMiddleware.php`, `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`, `database/seeders/AdminUserSeeder.php`
- Modify: `bootstrap/app.php` (alias middleware `role`), `app/Http/Controllers/Auth/RegisteredUserController.php` (panggil RegisterRequest; pesan Indonesia), `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (pesan login Indonesia + blokir `nonaktif`), `routes/web.php` (group `/admin`), `resources/views/auth/register.blade.php` (field Nama + Nomor HP), view Breeze yang memakai `->name` → `->nama`, `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/AuthTest.php`

**Interfaces:**
- Produces: middleware alias **`role`** (argumen tunggal: `role:admin` → 403 berbahasa Indonesia "Akses ditolak."); route name `admin.dashboard` (`GET /admin/dashboard`); `AdminUserSeeder` (email `admin@futsalbook.test`, password `password`, nama "Admin FutsalBook", no_hp `081234567890`); regex `no_hp` = `^(08|628)[0-9]{7,12}$`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/AuthTest.php`**

```php
<?php

use App\Models\User;

it('requires_valid_indonesian_phone_on_registration', function () {
    foreach (['abc', '0812', '628123'] as $bad) {
        $this->from('/register')->post('/register', [
            'nama' => 'Uji', 'email' => 'uji'.md5($bad).'@test.local',
            'no_hp' => $bad, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('no_hp');
    }
    foreach (['081234567890', '6281234567890'] as $ok) {
        $this->post('/register', [
            'nama' => 'Uji', 'email' => uniqid().'@test.local',
            'no_hp' => $ok, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();
    }
});

it('registers_pelanggan_with_default_role', function () {
    $this->post('/register', ['nama' => 'Rizky', 'email' => 'rizky@test.local',
        'no_hp' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
    $user = User::where('email', 'rizky@test.local')->firstOrFail();
    expect($user->role->value)->toBe('pelanggan')->and($user->status->value)->toBe('aktif');
});

it('blocks_pelanggan_from_admin_pages', function () {   // TC-06
    $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();
});

it('allows_admin_into_admin_dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/dashboard')->assertOk()->assertSee('Dashboard');
});

it('blocks_inactive_user_from_login', function () {
    User::factory()->create(['email' => 'nonaktif@test.local', 'password' => bcrypt('rahasia123'),
        'status' => \App\Enums\AktifStatus::Nonaktif]);
    $this->from('/login')->post('/login', ['email' => 'nonaktif@test.local', 'password' => 'rahasia123'])
        ->assertSessionHasErrors(['email' => 'Akun Anda tidak aktif.']);
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`docker compose exec app php artisan test --filter=AuthTest`)

- [ ] **Step 3: Implementasi**

1. `RegisterRequest`: rules `nama` required|max:100; `email` required|email|unique:users; `no_hp` required + `regex:/^(08|628)[0-9]{7,12}$/` dengan pesan "Nomor HP tidak valid. Gunakan format 08xx atau 628xx."; `password` min:8. Semua pesan validasi form auth dalam Bahasa Indonesia.
2. `RoleMiddleware::handle($request, Closure $next, string $role)`: user null atau `role->value !== $role` → `abort(403, 'Akses ditolak.')`. Daftarkan alias di `bootstrap/app.php`.
3. Login: sebelum/seraya `Auth::attempt`, bila kredensial cocok tetapi `status` nonaktif → error `email` "Akun Anda tidak aktif." (tanpa mencoba sesi).
4. Ganti kolom `name` → `nama` di view/controller Breeze yang terpublish (grep `->name` di `resources/views` + `app/Http/Controllers/Auth`); label registrasi "Nama Lengkap" & "Nomor HP".
5. Route admin: `Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(...)` + `GET dashboard` → view `admin.dashboard` (judul "Dashboard").
6. `AdminUserSeeder` + daftarkan di `DatabaseSeeder`.

- [ ] **Step 4: Jalankan — Expected: PASS; lalu verifikasi seeding bersih**

```bash
docker compose exec app php artisan test --filter=AuthTest          # Expected: PASS
docker compose exec app php artisan migrate:fresh --seed            # Expected: sukses; cek:
docker compose exec db mysql -ufutsalbook -pfutsalbook futsalbook -e "SELECT email, role FROM users"  # admin@futsalbook.test | admin
```

- [ ] **Step 5: Mutu + Commit**

```bash
composer lint:fix && composer lint && composer analyse
docker compose exec app composer test                                # seluruh suite
git add -A && git commit -m "feat: autentikasi Indonesia, RBAC role:admin, admin dashboard skeleton, seeder admin"
```

---

## Definition of Done (Plan A)

- [ ] `docker compose up -d --build` → `http://localhost:8080` 200; Mailpit 8025 terbuka
- [ ] `migrate:fresh --seed` sukses; akun admin tersedia
- [ ] Register menerima `081234567890` / `6281234567890`, menolak 3 sampah; pelanggan ditolak dari `/admin/**`
- [ ] `composer lint` · `composer analyse` · `docker compose exec app composer test` lulus semua
- [ ] Semua pesan tampilan/kendala dalam Bahasa Indonesia
- [ ] PROGRESS.md diperbarui + commit
