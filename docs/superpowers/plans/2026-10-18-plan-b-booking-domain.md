# Plan B — Booking Domain: Jadwal Publik, Booking Atomik, Pembayaran, Verifikasi Admin

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pelanggan bisa melihat jadwal publik, memilih slot, booking atomik (kode + `expired_at` 30 menit), mengunggah bukti bayar, dan melihat riwayat; admin memverifikasi pembayaran; expired booking kedaluwarsa otomatis; notifikasi terkirim; demo siap dengan seeder.

**Architecture:** Domain murni di `app/Domain/*` (pricing, slot grid, mesin status, booking service dengan lock per lapangan, expiry) dipanggil controller tipis; semua transisi status lewat `BookingStateMachine` satu pintu; notifikasi via job queue database (in-app + email Mailpit); gateway pembayaran lewat interface + fake adapter dulu.

**Tech Stack:** Laravel 13.x + Breeze Blade + Tailwind, MySQL 8, Pest 5, Pint, Larastan level 6, Docker Compose (app `artisan serve`, node, db, **scheduler, queue, mailpit — ditambahkan di Task 1**).

**Spec:** `docs/superpowers/specs/2026-10-17-futsalbook-design.md` (plan berasal dari spec — baca keduanya; keputusan bisnis ada di §6–§10)

**Masuk Plan B (disetujui user):** infra scheduler/queue/mailpit · pricing & slot grid · mesin status · booking atomik + anti-double-booking · kedaluwarsa (TC-04) · UI publik (beranda, lapangan, jadwal) · alur booking 4 langkah + upload bukti (TC-05) · riwayat · notifikasi in-app + email · verifikasi pembayaran admin (TC-07) · route file bukti + policy · adapter Midtrans fake + webhook · navigasi role-aware · seeder demo 3 lapangan.

**Keluar → Plan C/D:** CRUD admin lapangan/jam operasional/tarif/blokir slot · booking manual walk-in · aksi admin **tandai selesai / batalkan** · pembatalan & reschedule pelanggan (F-21/22) · e-ticket · dashboard/laporan/ekspor · promo (F-15), ulasan (F-16), booking berulang (F-17) · pengingat H-5 menit · kelola pelanggan · upload foto lapangan.

## Global Constraints

- PHP `^8.3`; Laravel **13.x**; MySQL 8; queue driver `database` (dev) — `sync` di test (phpunit.xml sudah).
- **Lokasi perintah:** SEMUA perintah yang menyentuh MySQL **dan** semua gerbang mutu dijalankan di container: `docker compose exec app php artisan …`, `docker compose exec app composer lint|analyse|test`. Aset dev via container `node` (vite dev, port 5173) — `public/hot` sudah ada.
- **Port & URL aktual (beda dari Plan A):** app **http://localhost:8000** (`php artisan serve`), Mailpit UI **8025**/SMTP 1025, MySQL host **3307** → container 3306. `.env` masih `APP_URL=http://localhost:8080` → wajib diperbaiki Task 1.
- Kredensial dev: DB `rpl` / user `root` / password `secret`. DB test (phpunit.xml) `futsalbook_test` / `futsalbook` / `futsalbook` — sudah ada di volume; Task 1 menambah init-script untuk volume baru.
- Semua pesan UI, label, pesan validasi, dan pesan exception berbahasa **Indonesia**.
- `APP_TIMEZONE=Asia/Jakarta`; format rupiah `Rp 75.000`.
- Struktur: domain `app/Domain/{Booking,Pricing,Payment}/*`, enum `app/Enums/*`, controller publik/pelanggan `app/Http/Controllers/*`, admin `app/Http/Controllers/Admin/*`, FormRequest `app/Http/Requests/*`, view `resources/views/{pelanggan,admin}/*`, policy `app/Policies/*` (spec §4.1).
- Aturan terkunci spec: anti-double-booking = **satu transaksi + `SELECT … FOR UPDATE` baris `fields`** (§6.3); semua transisi status lewat **`BookingStateMachine::transisi()`** (§6.2); `expired_at = created_at + 30 menit`; kode `FB-YYMMDD-XXXX`; booking maksimal **H+30**; grid 1 jam; `bookings.selesai` tidak bisa diubah.
- `.env` tidak pernah di-commit; commit konvensional bertahap.
- **Gerbang mutu tiap task:** `docker compose exec app composer lint` + `composer analyse` + `composer test` lulus sebelum commit.

## Review Focus

Lima hal yang paling mungkin merusak software bila lolos dari Plan B (spec menyiratkannya, tiap butir punya test di task yang memilikinya):

1. **Slot lampau / di luar H+30 / durasi non-1-jam diterima** (BR-02, BR-06, asumsi §16) → test di Task 6: `booking_menolak_jam_sudah_lewat`, `booking_menolak_di_luar_rentang_h30`, `booking_menolak_durasi_bukan_kelipatan_jam`.
2. **Transisi status ilegal atau aktor salah tetap jalan** (SRS-F-26) → test di Task 4: `menolak_transisi_di_luar_matriks` + `menolak_aktor_yang_tidak_dibenarkan` (pelanggan tak boleh `dikonfirmasi`).
3. **Unggahan bukti sampah diterima** (TC-05, NF-06) → test di Task 9: `menolak_bukti_5mb_dan_bukan_gambar` (mimes jpg/jpeg/png/pdf, max 2048 KB).
4. **Riwayat / file bukti orang lain bisa dibuka** (spec §7 route file + Policy) → test di Task 9 & 10: `riwayat_orang_lain_ditolak_403`, `file_bukti_hanya_admin_atau_pemilik`.
5. **Webhook Midtrans palsu/kedua kali tetap diproses** (§8.2) → test di Task 11: `webhook_signature_salah_ditolak_403`, `webhook_settlement_ganda_idempoten`.

---

## File Structure (Plan B)

```
docker-compose.yml + docker/entrypoint-initdb.d/init-test.sql     # Task 1 (scheduler, queue, mailpit, DB test)
.env.example · README.md                                          # Task 1 (APP_URL 8000, Mailpit, perintah)
app/Domain/Pricing/{PricingCalculator,PricingValidator}.php        # Task 2
app/Enums/DayType.php (+ method forDate)                           # Task 2
app/Domain/Booking/{SlotGrid,Slot,BookingService,ExpiryService}.php # Task 3, 6, 7
app/Enums/SlotStatus.php · app/Domain/Booking/BookingStateMachine.php
app/Exceptions/{InvalidTransitionException,SlotTidakTersediaException}.php
app/Jobs/SendBookingNotification.php · app/Mail/BookingMail.php · app/Services/BookingNotifier.php  # Task 5
app/Console/Commands/ExpireBookings.php · routes/console.php       # Task 7
app/Http/Controllers/{BerandaController,LapanganController,JadwalController}.php          # Task 8
app/Http/Controllers/{BookingController,PembayaranController,RiwayatController,NotifikasiController}.php  # Task 9
app/Http/Requests/{StoreBookingRequest,UploadBuktiRequest}.php · config/bank.php          # Task 9
app/Http/Controllers/Admin/{BookingController,PembayaranController}.php · app/Http/Controllers/FileController.php  # Task 10
app/Policies/BookingPolicy.php (Task 9) · resources/views/admin/{booking,pembayaran}/index.blade.php  # Task 10
app/Domain/Payment/{PaymentGatewayInterface,GatewayPayment,MidtransGateway,FakeMidtransGateway,WebhookVerifier}.php  # Task 11
config/midtrans.php · resources/views/midtrans/uji.blade.php       # Task 11
resources/views/pelanggan/{beranda,lapangan,jadwal,booking,pembayaran,riwayat,notifikasi}.blade.php  # Task 8–9
resources/views/layouts/navigation.blade.php (role-aware)          # Task 8
database/seeders/DemoSeeder.php · tests/Feature/DemoSeederTest.php # Task 12
tests/Unit/{PricingTest,SlotGridTest,BookingStateMachineTest}.php  # Task 2–4
tests/Feature/{BookingFlowTest,PaymentUploadTest,AdminVerificationTest,GatewayTest,BerandaTest}.php  # 6, 9–11
tests/Concurrency/DoubleBookingTest.php · phpunit.xml (testsuite Concurrency)  # Task 6
docs/PROGRESS.md                                                    # Task 12
```

---

### Task 1: Infra Docker — scheduler, queue, mailpit + selaraskan .env/README

**Files:**
- Modify: `docker-compose.yml`
- Create: `docker/entrypoint-initdb.d/init-test.sql`
- Modify: `.env.example`, `.env` lokal (tidak di-commit), `README.md`

**Interfaces:**
- Produces: service **`scheduler`** (loop `schedule:run` tiap 60 dtk), **`queue`** (`queue:work --tries=3`), **`mailpit`** (SMTP 1025, UI http://localhost:8025) memakai image build yang sama dengan `app`; `APP_URL=http://localhost:8000`; DB test dibuat otomatis pada volume baru (user `futsalbook` / `futsalbook`, DB `futsalbook_test`).
- Dipakai: Task 7 (jadwal `bookings:expire`), Task 5 (queue job), semua task email.

- [ ] **Step 1: Tambah 3 service ke `docker-compose.yml`**

`scheduler`: build `.` (image sama dengan `app`), `command: sh -c "while true; do php artisan schedule:run; sleep 60; done"`, `depends_on: db`. `queue`: `command: php artisan queue:work --tries=3 --sleep=3`, `depends_on: db`. `mailpit`: image `axllent/mailpit`, ports `8025:8080` dan `1025:1025`. Semua (kecuali mailpit) mount `./:/var/www/html` seperti `app`.

- [ ] **Step 2: Init script DB test untuk volume baru**

Buat `docker/entrypoint-initdb.d/init-test.sql`:

```sql
CREATE DATABASE IF NOT EXISTS futsalbook_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'futsalbook'@'%' IDENTIFIED BY 'futsalbook';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE VIEW, SHOW VIEW, CREATE ROUTINE, ALTER ROUTINE, TRIGGER, LOCK TABLES, CREATE TEMPORARY TABLES, EXECUTE ON futsalbook_test.* TO 'futsalbook'@'%';
```

Mount ke service `db`: `./docker/entrypoint-initdb.d:/docker-entrypoint-initdb.d:ro`. Catatan: hanya jalan saat volume DB **baru**; volume sekarang sudah punya DB test.

- [ ] **Step 3: Selaraskan `.env.example`, `.env`, `README.md`**

Pin: `APP_URL=http://localhost:8000` (di keduanya), `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, `QUEUE_CONNECTION=database`. README: ganti port 8080 → **8000**, tambah Mailpit 8025, kredensial DB `rpl`/`root`/`secret`, perintah `docker compose exec app composer lint|analyse|test`. Jangan commit `.env`.

- [ ] **Step 4: Nyalakan & buktikan jalan**

```bash
docker compose up -d --build
docker compose ps                                         # Expected: app, node, db, scheduler, queue, mailpit semuanya Up
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000        # Expected: 200
docker compose exec app php artisan tinker --execute='Illuminate\Support\Facades\Mail::raw("isi pesan uji", fn ($m) => $m->to("uji@test.local")->subject("Uji Plan B")); echo "terkirim";'
curl -s "http://localhost:8025/api/v1/messages" | grep -c '"ID"'   # Expected: >= 1 (email masuk Mailpit)
```

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add docker-compose.yml docker/entrypoint-initdb.d .env.example README.md
git commit -m "chore: tambah service scheduler, queue, mailpit + selaraskan port 8000"
```

---

### Task 2: Domain pricing — `DayType::forDate`, `PricingCalculator`, `PricingValidator`

**Files:**
- Modify: `app/Enums/DayType.php`
- Create: `app/Domain/Pricing/{PricingCalculator,PricingValidator}.php`, `app/Exceptions/TarifTidakDitemukanException.php`
- Test: `tests/Unit/PricingTest.php`

**Interfaces:**
- Produces (dipakai Task 3 & 6):
  - `DayType::forDate(\DateTimeInterface $tanggal): DayType` — Senin–Jumat `Kerja`, Sabtu & Minggu `AkhirPekan`.
  - `new PricingCalculator(Field $field, string $tanggal)` (konstruktor; `$tanggal` `Y-m-d`), `->hargaPerJam(string $jam): int` (jam `HH:00` → harga jam itu), `->total(string $jamMulai, string $jamSelesai): int` (jumlah per jam; lempar `TarifTidakDitemukanException` bila ada jam tanpa tarif).
  - `PricingValidator::cek(Field $field, DayType $tipe, array $rentang): array` — `$rentang` = daftar `['jam_mulai'=>'08:00','jam_selesai'=>'17:00','harga_per_jam'=>100000]`; mengembalikan `list<string>` pesan kesalahan Indonesia (kosong = valid). Aturan: rentang tak boleh tumpang tindih; union rentang **wajib menutupi** seluruh jam operasional hari bertipe `$tipe` (dari `jam_buka` terkecil ke `jam_tutup` terbesar; baris NULL dilewati) tanpa celah.

- [ ] **Step 1: Tulis test gagal — `tests/Unit/PricingTest.php`**

```php
<?php

use App\Domain\Pricing\PricingCalculator;
use App\Domain\Pricing\PricingValidator;
use App\Enums\DayType;
use App\Models\Field;
use App\Models\Pricing;

it('memilih_tipe_hari_dari_tanggal', function () {
    expect(DayType::forDate(new DateTime('2026-10-19')))->toBe(DayType::Kerja)      // Senin
        ->and(DayType::forDate(new DateTime('2026-10-24')))->toBe(DayType::AkhirPekan) // Sabtu
        ->and(DayType::forDate(new DateTime('2026-10-25')))->toBe(DayType::AkhirPekan); // Minggu
});

it('menghitung_harga_per_jam_dan_total', function () {
    $field = Field::factory()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '18:00', 'harga_per_jam' => 100000]);
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '18:00', 'jam_selesai' => '23:00', 'harga_per_jam' => 150000]);
    $k = new PricingCalculator($field, '2026-10-19'); // Senin
    expect($k->hargaPerJam('18:00'))->toBe(150000)
        ->and($k->total('16:00', '20:00'))->toBe(100000 * 2 + 150000 * 2);
});

it('melempar_bila_tarif_tidak_menutupi_jam', function () {
    $field = Field::factory()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'harga_per_jam' => 100000]);
    expect(fn () => (new PricingCalculator($field, '2026-10-19'))->total('11:00', '13:00'))
        ->toThrow(App\Exceptions\TarifTidakDitemukanException::class);
});

it('menolak_pricing_dengan_celah_dan_tumpang_tindih', function () {
    $field = Field::factory()->withOperatingHours()->create(); // 08:00–22:00 tiap hari
    expect(implode(' | ', PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'harga_per_jam' => 100000],
        ['jam_mulai' => '13:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ])))->toContain('celah');   // celah 12:00–13:00

    expect(implode(' | ', PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '14:00', 'harga_per_jam' => 100000],
        ['jam_mulai' => '13:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ])))->toContain('tumpang tindih');

    expect(PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ]))->toBe([]);
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL**

```bash
docker compose exec app php artisan test --filter=PricingTest
```

- [ ] **Step 3: Implementasi**

`DayType::forDate()` (Senin=1…Minggu=0 pada Carbon: 0/6 → `AkhirPekan`). `PricingCalculator`: ambil `pricing` milik field untuk tipe hari `$tanggal`, cocokkan `jam_mulai <= $jam < jam_selesai`; `total` iterasi per jam dari `jam_mulai` ke `jam_selesai` (kelipatan 1 jam). `PricingValidator::cek`: urutkan rentang, deteksi tumpang tindih (mulai < selesai sebelumnya) dan celah (mulai > selesai sebelumnya, atau ujung bawah/tutup tidak tepat), bandingkan dengan interval operasional (min buka–max tutup hari bertipe itu). Pesan celah mengandung kata "celah", pesan overlap mengandung "tumpang tindih".

- [ ] **Step 4: Jalankan — Expected: PASS** (perintah sama)

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: domain pricing — kalkulator, validator celah/tumpang tindih, DayType dari tanggal"
```

---

### Task 3: Domain slot — `SlotStatus`, DTO `Slot`, `SlotGrid`

**Files:**
- Create: `app/Enums/SlotStatus.php`, `app/Domain/Booking/{SlotGrid,Slot}.php`
- Test: `tests/Unit/SlotGridTest.php`

**Interfaces:**
- Produces (dipakai Task 6, 8, 9):
  - `SlotStatus{Tersedia='tersedia', Ditahan='ditahan', Terpesan='terpesan', Diblokir='diblokir'}`
  - `new Slot(string $jamMulai, string $jamSelesai, int $harga, SlotStatus $status, bool $bisaDipilih)` (readonly props)
  - `SlotGrid::forField(Field $field, string $tanggal): array` → `list<Slot>` 1 jam mengikuti jam operasional hari itu; **urutan prioritas status: Diblokir > Terpesan > Ditahan > Tersedia**; `bisaDipilih` false bila status ≠ Tersedia atau slot lampau.
  - Definisi status (spec §6.1): Diblokir = rentang `blocked_slots`; Terpesan = booking `dikonfirmasi`/`selesai`; Ditahan = booking `menunggu_verifikasi` **atau** `menunggu_pembayaran` yang **belum lewat `expired_at`** (booking lewat `expired_at` **diabaikan** — cek lazy §6.4); Tersedia = selain itu.
  - **Bila belum ada tarif untuk sebuah jam → `harga = 0` (tanpa exception)** — `SlotGrid` tidak boleh membuat halaman publik error; penolakan booking tanpa tarif ada di `BookingService` (Task 6).
  - Slot lampau: `tanggal` = hari ini **dan** `jam_mulai` sudah ≤ waktu sekarang → `bisaDipilih=false` (status tetap dihitung normal).

- [ ] **Step 1: Tulis test gagal — `tests/Unit/SlotGridTest.php`**

```php
<?php

use App\Domain\Booking\SlotGrid;
use App\Enums\BookingStatus;
use App\Enums\SlotStatus;
use App\Models\BlockedSlot;
use App\Models\Field;
use App\Models\Booking;

it('membuat_slot_per_jam_dari_jam_operasional', function () {
    $field = Field::factory()->withOperatingHours()->create();
    \App\Models\Pricing::factory()->for($field)->create(['tipe_hari' => \App\Enums\DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 120000]);
    $slots = SlotGrid::forField($field, '2026-10-19');
    expect($slots)->toHaveCount(14)
        ->and($slots[0]->jamMulai)->toBe('08:00')
        ->and($slots[0]->status)->toBe(SlotStatus::Tersedia)
        ->and($slots[0]->harga)->toBe(120000);
});

it('menandai_status_diblokir_terpesan_ditahan', function () {
    $field = Field::factory()->withOperatingHours()->create();
    BlockedSlot::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
    Booking::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00', 'status' => BookingStatus::Dikonfirmasi]);
    Booking::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '13:00', 'jam_selesai' => '14:00', 'status' => BookingStatus::MenungguVerifikasi]);
    $byJam = collect(SlotGrid::forField($field, '2026-10-19'))->keyBy('jamMulai');
    expect($byJam['09:00']->status)->toBe(SlotStatus::Diblokir)
        ->and($byJam['11:00']->status)->toBe(SlotStatus::Terpesan)
        ->and($byJam['13:00']->status)->toBe(SlotStatus::Ditahan)
        ->and($byJam['15:00']->status)->toBe(SlotStatus::Tersedia);
});

it('mengabaikan_booking_yang_sudah_lewat_expired_at', function () {
    $field = Field::factory()->withOperatingHours()->create();
    Booking::factory()->for($field)->create([
        'tanggal' => '2026-10-19', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute(),
    ]);
    $byJam = collect(SlotGrid::forField($field, '2026-10-19'))->keyBy('jamMulai');
    expect($byJam['11:00']->status)->toBe(SlotStatus::Tersedia);
});

it('menutup_slot_lampau_pada_hari_ini', function () {
    $field = Field::factory()->withOperatingHours()->create();
    $sekarang = now();
    if ($sekarang->hour < 10) {
        $this->markTestSkipped('waktu server sebelum jam 10 — jam uji harus lewat');
    }
    $byJam = collect(SlotGrid::forField($field, $sekarang->toDateString()))->keyBy('jamMulai');
    expect($byJam['08:00']->bisaDipilih)->toBeFalse()
        ->and($byJam['08:00']->status)->toBe(SlotStatus::Tersedia);
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`docker compose exec app php artisan test --filter=SlotGridTest`)

- [ ] **Step 3: Implementasi**

`SlotGrid::forField`: ambil `operating_hours` untuk hari Carbon `dayOfWeek` tanggal (Min=0 → 7, Sen=1 … Sab=6 → kolom `hari`); bila tutup/kosong → `[]`. Bangun rentang per jam dari `jam_buka` ke `jam_tutup`, isi harga dari `PricingCalculator`, lalu tandai status dari kumpulan `blocked_slots` + booking `field_id`+`tanggal` (satu query, rentang tumpang tindih per jam), dan `bisaDipilih` (status Tersedia + bukan lampau). Booking `menunggu_pembayaran` dengan `expired_at <= now` tidak dihitung sama sekali.

- [ ] **Step 4: Jalankan — Expected: PASS**

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: SlotGrid — grid per jam, 4 status, cek lazy kedaluwarsa, blokir slot lampau"
```

---

### Task 4: `BookingStateMachine` — satu pintu transisi status

**Files:**
- Create: `app/Domain/Booking/BookingStateMachine.php`, `app/Exceptions/InvalidTransitionException.php`
- Test: `tests/Unit/BookingStateMachineTest.php`

**Interfaces:**
- Produces (dipakai Task 6, 7, 9, 10, 11):
  - `BookingStateMachine::transisi(Booking $booking, BookingStatus $ke, string $aktor, ?int $userId = null, ?string $alasan = null): Booking`
  - `$aktor` ∈ `'pelanggan' | 'admin' | 'sistem'`.
  - Matriks persis spec §6.2:

| Dari | Ke | Aktor diizinkan |
|---|---|---|
| menunggu_pembayaran | menunggu_verifikasi | pelanggan, sistem |
| menunggu_pembayaran | dikonfirmasi | sistem |
| menunggu_pembayaran | kedaluwarsa | sistem |
| menunggu_pembayaran | dibatalkan | pelanggan, admin |
| menunggu_verifikasi | dikonfirmasi | admin |
| menunggu_verifikasi | ditolak | admin |
| dikonfirmasi | selesai | admin |
| dikonfirmasi | dibatalkan | admin |
| ditolak / dibatalkan / kedaluwarsa / selesai | — (final) | — |

  - Efek samping: set `status`; salin `$alasan` ke `bookings.alasan` (bila diisi); set `expired_at = null` saat keluar dari `menunggu_pembayaran`; `ActivityLog::record($userId, 'booking.status', ['dari' => …, 'ke' => …, 'aktor' => …, 'alasan' => …])`. Transisi/aktor di luar matriks → `InvalidTransitionException` (pesan: `"Transisi status booking tidak diizinkan."`).

- [ ] **Step 1: Tulis test gagal — `tests/Unit/BookingStateMachineTest.php`**

```php
<?php

use App\Domain\Booking\BookingStateMachine;
use App\Enums\BookingStatus;
use App\Models\Booking;

it('mengizinkan_transisi_sesuai_matriks_dan_mencatat_log', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'admin', userId: 1);
    expect($b->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and(App\Models\ActivityLog::latest()->first()->aksi)->toBe('booking.status');
});

it('menolak_transisi_di_luar_matriks', function () {          // SRS-F-26
    $b = Booking::factory()->create(['status' => BookingStatus::Selesai]);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'admin'))
        ->toThrow(App\Exceptions\InvalidTransitionException::class);
});

it('menolak_aktor_yang_tidak_dibenarkan', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'pelanggan'))
        ->toThrow(App\Exceptions\InvalidTransitionException::class);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Ditolak, 'sistem'))
        ->toThrow(App\Exceptions\InvalidTransitionException::class);
});

it('mengosongkan_expired_at_keluar_dari_menunggu_pembayaran', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(30)]);
    BookingStateMachine::transisi($b, BookingStatus::MenungguVerifikasi, 'pelanggan');
    expect($b->expired_at)->toBeNull();
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=BookingStateMachineTest`)

- [ ] **Step 3: Implementasi**

Konstanta matriks `array<BookingStatus, array<BookingStatus, list<string>>>` sesuai tabel; `transisi()` cek keberadaan ke & aktor → lempar `InvalidTransitionException` bila tidak ada; selain itu tulis efek samping dan simpan (`$booking->save()`).

- [ ] **Step 4: Jalankan — Expected: PASS**

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: BookingStateMachine satu pintu — matriks transisi + aktor + activity log"
```

---

### Task 5: Notifikasi — job queue, mailable, notifier

**Files:**
- Create: `app/Jobs/SendBookingNotification.php`, `app/Mail/BookingMail.php`, `app/Services/BookingNotifier.php`
- Test: `tests/Feature/NotificationTest.php`

**Interfaces:**
- Produces (dipakai Task 6, 7, 10, 11): `BookingNotifier::kirim(Booking $booking, string $peristiwa): void` dengan `$peristiwa` ∈ `'dibuat' | 'dikonfirmasi' | 'ditolak' | 'kedaluwarsa'` — mendorong job `SendBookingNotification(bookingId, peristiwa)` ke queue `database`.
- Job `SendBookingNotification` (`$tries = 3`): tulis 1 baris `notifications` (`judul`/`pesan` Indonesia per peristiwa) + kirim `BookingMail` (Bahasa Indonesia, subject = judul) ke `$booking->user->email`.
- **Judul dipakai test Task 10 (pin):** `dibuat` → `"Booking {kode_booking} dibuat"`, `dikonfirmasi` → `"Booking {kode_booking} Dikonfirmasi"`, `ditolak` → `"Booking {kode_booking} Ditolak"`, `kedaluwarsa` → `"Booking {kode_booking} Kedaluwarsa"`. Pesan dibuat memuat kode, total `Rp …`, dan batas bayar `expired_at`; pesan ditolak memuat `$booking->alasan`.
- Dipakai test: `Queue::assertPushed(SendBookingNotification::class)`; `Mail::fake()` + `Mail::assertSent(BookingMail::class)`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/NotificationTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Jobs\SendBookingNotification;
use App\Mail\BookingMail;
use App\Models\Booking;
use App\Services\BookingNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

it('mendorong_job_notifikasi_ke_queue_database', function () {
    Queue::fake();
    $b = Booking::factory()->create();
    BookingNotifier::kirim($b, 'dibuat');
    Queue::assertPushed(SendBookingNotification::class, fn ($job) => $job->bookingId === $b->id && $job->peristiwa === 'dibuat');
});

it('job_menulis_notifikasi_in_app_dan_mengirim_email', function () {
    Mail::fake();
    $b = Booking::factory()->create(['status' => BookingStatus::Dikonfirmasi]);
    (new SendBookingNotification($b->id, 'dikonfirmasi'))->handle();
    expect(App\Models\InAppNotification::where('user_id', $b->user_id)->latest('id')->first()->pesan)
        ->toContain($b->kode_booking);
    Mail::assertSent(BookingMail::class, fn (BookingMail $mail) => $mail->hasTo($b->user->email));
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=NotificationTest`)

- [ ] **Step 3: Implementasi**

`BookingNotifier::kirim` → `SendBookingNotification::dispatch($b->id, $peristiwa)` (job `ShouldQueue`, public readonly props `$bookingId`, `$peristiwa`). `handle()`: ambil booking (bila sudah tidak ada → return), susun `judul`/`pesan` per peristiwa (contoh dibuat: judul `"Booking {kode}"`, pesan berisi kode, total, dan batas bayar; ditolak menyebut `$booking->alasan`), tulis `InAppNotification`, lalu `Mail::to(...)->send(new BookingMail($booking, $peristiwa, $judul, $pesan))`. Daftarkan tidak perlu (job auto-resolve).

- [ ] **Step 4: Jalankan — Expected: PASS**

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: notifikasi booking — job queue database, in-app + email"
```

---

### Task 6: `BookingService` — konfirmasi atomik + anti-double-booking (TC-01, TC-02, TC-03)

**Files:**
- Create: `app/Domain/Booking/BookingService.php`, `app/Exceptions/SlotTidakTersediaException.php`
- Create: `tests/Feature/BookingFlowTest.php`, `tests/Concurrency/DoubleBookingTest.php`
- Modify: `phpunit.xml` (tambah testsuite `Concurrency`)

**Interfaces:**
- Consumes: `PricingCalculator` (Task 2), `SlotGrid` (Task 3), `BookingNotifier::kirim($b, 'dibuat')` (Task 5).
- Produces (dipakai Task 9): `BookingService::buat(User $pelanggan, Field $field, string $tanggal, string $jamMulai, string $jamSelesai): Booking` — status `menunggu_pembayaran`, `expired_at = now+30 menit`, `subtotal = total_harga` (diskon 0 — promo Plan D), kode `FB-YYMMDD-XXXX` unik, 1 payment `belum_dibayar` `manual_transfer`, setelah commit: `ActivityLog::record` + `BookingNotifier::kirim($b, 'dibuat')`.
  - Exception: `SlotTidakTersediaException` (pesan `"Slot sudah tidak tersedia. Silakan pilih jadwal lain."`) untuk tabrakan; `ValidationException` berbahasa Indonesia untuk: durasi < 1 jam / bukan kelipatan 1 jam, waktu lampau (`tanggal jam_mulai` ≤ sekarang), tanggal > H+30, dan **tarif belum tersedia** (tangkap `TarifTidakDitemukanException` dari `PricingCalculator` → pesan `"Tarif untuk jadwal ini belum tersedia."`).

- [ ] **Step 1: Tulis test gagal — `tests/Feature/BookingFlowTest.php`**

```php
<?php

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Exceptions\SlotTidakTersediaException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;

it('booking_slot_kosong_berhasil_dengan_status_menunggu_pembayaran', function () {   // TC-01
    $field = Field::factory()->withOperatingHours()->create();
    $user = User::factory()->create();
    $b = app(BookingService::class)->buat($user, $field, now()->addDay()->toDateString(), '10:00', '12:00');
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and($b->kode_booking)->toMatch('/^FB-\d{6}-[A-Z0-9]{4}$/')
        ->and($b->expired_at->diffInMinutes(now()))->toBeCloseTo(30, 1)
        ->and($b->payments)->toHaveCount(1)
        ->and($b->total_harga)->toBe($b->subtotal - $b->diskon);
});

it('booking_slot_yang_sudah_dipesan_ditolak', function () {                          // TC-02
    $field = Field::factory()->withOperatingHours()->create();
    Booking::factory()->for($field)->create([
        'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::Dikonfirmasi,
    ]);
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDay()->toDateString(), '11:00', '13:00'))
        ->toThrow(SlotTidakTersediaException::class);
});

it('booking_menolak_jam_sudah_lewat', function () {
    if (now()->hour < 2) { $this->markTestSkipped('butuh waktu server >= jam 02'); }
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->toDateString(), '08:00', '09:00'))
        ->toThrow(Illuminate\Validation\ValidationException::class);
});

it('booking_menolak_di_luar_rentang_h30', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDays(31)->toDateString(), '10:00', '11:00'))
        ->toThrow(Illuminate\Validation\ValidationException::class);
});

it('booking_menolak_durasi_bukan_kelipatan_jam', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDay()->toDateString(), '10:00', '11:30'))
        ->toThrow(Illuminate\Validation\ValidationException::class);
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=BookingFlowTest`)

- [ ] **Step 3: Tulis test konkurensi gagal — `tests/Concurrency/DoubleBookingTest.php`**

Pendekatan TC-03 tanpa thread: koneksi kedua `mysql2` memegang lock + insert (disimulasikan penulis bersamaan), koneksi default mencoba booking — pertama kena lock-wait timeout (tidak menang), setelah commit koneksi kedua upaya ulang ditolak domain karena tumpang tindih. Hasil akhir: hanya 1 booking aktif.

```php
<?php

namespace Tests\Concurrency;

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Exceptions\SlotTidakTersediaException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoubleBookingTest extends TestCase
{
    use DatabaseMigrations;   // tanpa pembungkus transaksi — kedua koneksi melihat data commit

    public function test_hanya_satu_yang_berhasil_memesan_slot_sama(): void   // TC-03
    {
        $tanggal = now()->addDay()->toDateString();
        $field = Field::factory()->withOperatingHours()->create();
        $penulisA = User::factory()->create();

        config(['database.connections.mysql2' => config('database.connections.mysql')]);
        $kedua = DB::connection('mysql2');

        // Penulis A: pegang lock lapangan + insert booking (belum commit)
        $kedua->beginTransaction();
        $kedua->table('fields')->where('id', $field->id)->lockForUpdate()->first();
        $kedua->table('bookings')->insert([
            'kode_booking' => 'FB-000000-A1A1',
            'user_id' => $penulisA->id,
            'field_id' => $field->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'subtotal' => 200000,
            'diskon' => 0,
            'total_harga' => 200000,
            'status' => BookingStatus::MenungguPembayaran->value,
            'expired_at' => now()->addMinutes(30),
            'sumber' => 'online',
            'created_by' => $penulisA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Penulis B (koneksi default): menunggu lock → timeout; tidak ada booking tercatat
        DB::statement('SET SESSION innodb_lock_wait_timeout = 2');
        try {
            app(BookingService::class)->buat(User::factory()->create(), $field, $tanggal, '11:00', '13:00');
            $this->fail('penulis B seharusnya kena lock-wait timeout');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        }
        // Booking A belum commit → koneksi default belum melihatnya, dan B gagal total
        $this->assertSame(0, Booking::count(), 'penulis B tidak boleh menyisipkan booking');

        // A commit → B upaya ulang → ditolak domain karena tumpang tindih
        $kedua->commit();
        try {
            app(BookingService::class)->buat(User::factory()->create(), $field, $tanggal, '11:00', '13:00');
            $this->fail('penulis B seharusnya ditolak karena slot sudah terpesan');
        } catch (SlotTidakTersediaException $e) {
            $this->assertSame('Slot sudah tidak tersedia. Silakan pilih jadwal lain.', $e->getMessage());
        }
        $this->assertSame(1, Booking::count(), 'hanya booking penulis A yang ada — TC-03');
    }
}
```

Tambahkan ke `phpunit.xml` (setelah testsuite Feature):

```xml
<testsuite name="Concurrency">
    <directory>tests/Concurrency</directory>
</testsuite>
```

- [ ] **Step 4: Jalankan — Expected: FAIL** (`docker compose exec app php artisan test --filter=DoubleBookingTest`)

- [ ] **Step 5: Implementasi `BookingService::buat`**

Algoritme wajib (inilah bagian yang tidak bisa ditebak dari signature — persis spec §6.3):

```php
$booking = DB::transaction(function () use (...) {
    DB::table('fields')->where('id', $field->id)->lockForUpdate()->first();   // 1. kunci baris lapangan
    // 2. cek overlap: booking aktif (menunggu_pembayaran..dikonfirmasi, kecuali sudah lewat expired_at)
    //    pada field_id + tanggal dengan rentang jam tumpang tindih → lempar SlotTidakTersediaException
    // 3. validasi durasi 1 jam kelipatan, bukan lampau, <= H+30 → ValidationException (pesan Indonesia)
    // 4. subtotal = (new PricingCalculator($field, $tanggal))->total($jamMulai, $jamSelesai)
    //    → tangkap TarifTidakDitemukanException → ValidationException "Tarif untuk jadwal ini belum tersedia."
    // 5. kode FB-YYMMDD-XXXX unik (loop Str::random(4) selama conflict), expired_at = now()->addMinutes(30)
    // 6. create booking (status menunggu_pembayaran, diskon 0) + payment belum_dibayar manual_transfer
});
ActivityLog::record($pelanggan->id, 'booking.dibuat', [...]);
BookingNotifier::kirim($booking, 'dibuat');
return $booking;
```

- [ ] **Step 6: Jalankan — Expected: PASS**

```bash
docker compose exec app php artisan test --filter=BookingFlowTest
docker compose exec app php artisan test --filter=DoubleBookingTest
```

- [ ] **Step 7: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
git add -A && git commit -m "feat: booking atomik dengan lock per lapangan, validasi H+30, TC-01/02/03"
```

---

### Task 7: Kedaluwarsa — `bookings:expire` + jadwal + cek lazy (TC-04)

**Files:**
- Create: `app/Domain/Booking/ExpiryService.php`, `app/Console/Commands/ExpireBookings.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/ExpiryTest.php`

**Interfaces:**
- Consumes: `BookingStateMachine::transisi($b, Kedaluwarsa, 'sistem')` (Task 4), `BookingNotifier::kirim($b, 'kedaluwarsa')` (Task 5), `SlotGrid` cek lazy (Task 3).
- Produces: `ExpiryService::kedaluwarsakan(): int` (jumlah yang diproses); command artisan **`bookings:expire`**; jadwal `Schedule::command('bookings:expire')->everyMinute()`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/ExpiryTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Models\Booking;

it('memproses_booking_yang_lewat_expired_at_saja', function () {                      // TC-04
    $lewat = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute()]);
    $aktif = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(20)]);

    $this->artisan('bookings:expire')->assertSuccessful();

    expect($lewat->fresh()->status)->toBe(BookingStatus::Kedaluwarsa)
        ->and($aktif->fresh()->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and(App\Models\InAppNotification::where('user_id', $lewat->user_id)->exists())->toBeTrue();
});

it('slot_terbuka_kembali_setelah_kedaluwarsa', function () {
    $b = Booking::factory()->create([
        'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute(),
    ]);
    $this->artisan('bookings:expire');
    $slot = collect(App\Domain\Booking\SlotGrid::forField($b->field, $b->tanggal))->firstWhere('jamMulai', '10:00');
    expect($slot->status->value)->toBe('tersedia');
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=ExpiryTest`)

- [ ] **Step 3: Implementasi**

`ExpiryService::kedaluwarsakan()`: select `menunggu_pembayaran AND expired_at <= now()` → per booking dalam transaksi: `BookingStateMachine::transisi(..., 'sistem')` → setelah commit `BookingNotifier::kirim($b, 'kedaluwarsa')` → hitung. Command `bookings:expire` memanggil service + `info("N booking kedaluwarsa.")`. `routes/console.php`: `Schedule::command('bookings:expire')->everyMinute();`.

- [ ] **Step 4: Jalankan — Expected: PASS; buktikan scheduler memanggilnya**

```bash
docker compose exec app php artisan test --filter=ExpiryTest     # PASS
docker compose exec app php artisan schedule:list                # Expected: bookings:expire · everyMinute
```

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: kedaluwarsa booking otomatis — command bookings:expire tiap menit (TC-04)"
```

---

### Task 8: UI publik — beranda, daftar/detail lapangan, jadwal slot, navigasi role-aware

**Files:**
- Create: `app/Http/Controllers/{BerandaController,LapanganController,JadwalController}.php`, `resources/views/pelanggan/{beranda,lapangan,lapangan-detail,jadwal}.blade.php`
- Modify: `routes/web.php` (ganti redirect `/` → beranda publik), `resources/views/layouts/navigation.blade.php` (tambah menu tamu & pelanggan), `tests/Feature/ExampleTest.php`
- Test: `tests/Feature/BerandaTest.php`

**Interfaces:**
- Consumes: `SlotGrid::forField()` (Task 3).
- Produces (dipakai Task 9): route name `beranda` (`GET /`), `lapangan.index` (`GET /lapangan`), `lapangan.show` (`GET /lapangan/{field}`), `jadwal.show` (`GET /jadwal` dengan query `field` (id) & `tanggal` `Y-m-d`, default lapangan pertama + hari ini). Hanya `fields.status = aktif` yang tampil (nonaktif → 404).
- Navigasi: tamu → Beranda, Lapangan, Jadwal, **Masuk/Daftar**; pelanggan → Jadwal, Riwayat, Notifikasi + dropdown nama (Profil, Keluar); admin → Dashboard, Booking, Pembayaran + dropdown nama. (Menu admin Riwayat tidak perlu; halaman admin dibuat Task 10 — tautan `admin.booking.index`/`admin.pembayaran.index` **boleh ditambahkan di Task 10** agar route selalu ada; di Task 8 cukup Dashboard + nama dropdown untuk admin.)

- [ ] **Step 1: Tulis test gagal — `tests/Feature/BerandaTest.php`**

```php
<?php

use App\Enums\AktifStatus;
use App\Models\Field;

it('beranda_dan_halaman_publik_bisa_dibuka_tamu', function () {
    $f = Field::factory()->withOperatingHours()->create(['nama' => 'Lapangan Utama']);
    $this->get('/')->assertOk()->assertSee('Lapangan Utama');
    $this->get('/lapangan')->assertOk()->assertSee('Lapangan Utama');
    $this->get('/lapangan/'.$f->id)->assertOk()->assertSee($f->nama);
    $this->get(route('jadwal.show', ['field' => $f->id, 'tanggal' => now()->addDay()->toDateString()]))
        ->assertOk()->assertSee('Tersedia');
});

it('menyembunyikan_lapangan_nonaktif', function () {
    $f = Field::factory()->create(['status' => AktifStatus::Nonaktif]);
    $this->get('/lapangan/'.$f->id)->assertNotFound();
});
```

Ubah `tests/Feature/ExampleTest.php` (sekarang menguji redirect ke login) menjadi:

```php
public function test_guest_sees_public_homepage(): void
{
    $this->get('/')->assertOk();
}
```

(Hapus test `authenticated_user_is_redirected_to_dashboard_from_home` — `/` kini halaman publik; ganti dengan `test_authenticated_user_can_open_dashboard` yang tetap `$this->actingAs(...)->get('/dashboard')->assertOk();`)

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter="BerandaTest|ExampleTest"`)

- [ ] **Step 3: Implementasi**

Route `GET /` → `BerandaController` (view beranda: hero singkat + grid lapangan aktif + CTA "Lihat Jadwal"); `GET /lapangan` & `GET /lapangan/{field}` (detail: nama, jenis lantai, deskripsi, foto-atau-placeholder, tombol ke jadwal); `GET /jadwal` (pilih lapangan via dropdown/dari query + input tanggal + tabel slot: jam, harga, status, tombol "Pilih" hanya `bisaDipilih`). Semua view `x-app-layout`.

**`navigation.blade.php` wajib diperbaiki untuk tamu:** kode sekarang memanggil `Auth::user()->nama` tanpa guard → error 500 saat halaman publik dibuka tamu. Bungkus dengan `Auth::check()`: tamu → tautan Beranda/Lapangan/Jadwal + tombol **Masuk** (`route('login')`) & **Daftar** (`route('register')`); pelanggan → Jadwal, Riwayat, Notifikasi + dropdown nama (Profil, Keluar); admin → Dashboard + dropdown nama (import `App\Enums\Role`; menu admin Booking/Pembayaran menyusul di Task 10). Tombol "Pilih" pada jadwal untuk tamu mengarah ke `route('login')`; untuk pelanggan `route('booking.create', ...)` (halaman dibuat Task 9 — bila Task 9 belum jalan, cukup arahkan tamu ke login dan pelanggan ke `#`).

- [ ] **Step 4: Jalankan — Expected: PASS; verifikasi manual**

```bash
docker compose exec app php artisan test --filter="BerandaTest|ExampleTest"
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/    # Expected: 200 (beranda, bukan redirect)
```

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: beranda/daftar/detail lapangan + jadwal slot publik + navigasi role-aware"
```

---

### Task 9: UI booking 4 langkah — pilih slot, konfirmasi, bayar (TC-05), riwayat, notifikasi

**Files:**
- Create: `app/Http/Controllers/{BookingController,PembayaranController,RiwayatController,NotifikasiController}.php`, `app/Http/Requests/{StoreBookingRequest,UploadBuktiRequest}.php`, `app/Policies/BookingPolicy.php`, `config/bank.php`
- Create: `resources/views/pelanggan/{booking-create,pembayaran,riwayat,riwayat-detail,notifikasi}.blade.php`
- Modify: `routes/web.php` (group pelanggan `middleware('auth')`), `resources/views/pelanggan/jadwal.blade.php` (tombol Pilih → `booking.create`)
- Test: `tests/Feature/BookingPagesTest.php`, `tests/Feature/PaymentUploadTest.php`

**Interfaces:**
- Consumes: `BookingService::buat()` (Task 6), `BookingStateMachine::transisi(..., 'menunggu_verifikasi', 'pelanggan')` (Task 4), `BookingNotifier::kirim` via transisi? **Tidak** — kirim notifikasi `'dibuat'` sudah di Task 6; setelah upload bukti cukup transisi status + `ActivityLog` (notifikasi verifikasi menyusul saat admin memutus).
- Produces (dipakai Task 10–11):
  - Route: `GET /booking/{field}` name `booking.create` (query `tanggal`, opsional `jam_mulai`/`jam_selesai` → tampilkan ringkasan + total), `POST /booking` name `booking.store` (auth), `GET|POST /pembayaran/{booking}` name `pembayaran.show` / `pembayaran.upload`, `GET /riwayat` name `riwayat.index`, `GET /riwayat/{booking}` name `riwayat.show`, `GET /notifikasi` name `notifikasi.index`, `POST /notifikasi/{notification}/baca` name `notifikasi.baca`.
  - `UploadBuktiRequest`: `bukti` → `file|mimes:jpg,jpeg,png,pdf|max:2048`, pesan Indonesia (TC-05). Simpan ke disk `local` (root `storage/app/private`) path `bukti/{Str::random(40)}.{ext}`.
  - `config/bank.php` + `.env` (`BANK_NAMA`, `BANK_ATAS_NAMA`, `BANK_NO_REK`) — instruksi transfer manual (SRS-F-23).
  - Akses: pemilik booking saja (lain → 403 via `BookingPolicy`); `pembayaran.show` hanya bila status `menunggu_pembayaran`.
  - Setelah upload sukses: payment terakhir → `menunggu_verifikasi` (isi `bukti_path`), booking → `menunggu_verifikasi` (Task 4), log, redirect `riwayat.show` + pesan sukses.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/BookingPagesTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;

it('tamu_dialihkan_ke_login_saat_konfirmasi_booking', function () {
    $f = Field::factory()->withOperatingHours()->create();
    $this->post('/booking', ['field_id' => $f->id, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '11:00'])
        ->assertRedirect('/login');
});

it('pelanggan_booking_lewat_http_mendapat_kode_dan_halaman_pembayaran', function () {   // TC-01 HTTP
    $f = Field::factory()->withOperatingHours()->create();
    $this->actingAs(User::factory()->create())
        ->post('/booking', ['field_id' => $f->id, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
    $b = Booking::latest('id')->first();
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and(session('sukses'))->toContain($b->kode_booking);
});

it('slot_sudah_dipesan_menghasilkan_error_sesi', function () {      // TC-02 HTTP
    $f = Field::factory()->withOperatingHours()->create();
    $t = now()->addDay()->toDateString();
    Booking::factory()->for($f)->create(['tanggal' => $t, 'jam_mulai' => '10:00', 'jam_selesai' => '12:00', 'status' => BookingStatus::Dikonfirmasi]);
    $this->actingAs(User::factory()->create())
        ->from(route('booking.create', ['field' => $f->id, 'tanggal' => $t]))
        ->post('/booking', ['field_id' => $f->id, 'tanggal' => $t, 'jam_mulai' => '11:00', 'jam_selesai' => '13:00'])
        ->assertSessionHasErrors('jam_mulai');
});

it('riwayat_hanya_menampilkan_booking_milik_sendiri', function () {
    $milik = Booking::factory()->create();
    $asing = Booking::factory()->create();
    $this->actingAs($milik->user)->get('/riwayat')
        ->assertOk()->assertSee($milik->kode_booking)->assertDontSee($asing->kode_booking);
    $this->actingAs($milik->user)->get('/riwayat/'.$asing->id)->assertForbidden();
});
```

- [ ] **Step 2: Tulis test upload — `tests/Feature/PaymentUploadTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\User;

it('menolak_bukti_5mb_dan_bukan_gambar', function () {                                  // TC-05
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => \Illuminate\Http\UploadedFile::fake()->create('besar.jpg', 5120)])
        ->assertSessionHasErrors('bukti');
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => \Illuminate\Http\UploadedFile::fake()->create('app.exe', 10, 'application/x-msdownload')])
        ->assertSessionHasErrors('bukti');
});

it('upload_bukti_sah_mengubah_status_ke_menunggu_verifikasi', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png')])
        ->assertRedirect(route('riwayat.show', $b))->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi)
        ->and($b->payments()->latest('id')->first()->status)->toBe(PaymentStatus::MenungguVerifikasi);
});

it('pembayaran_booking_selain_menunggu_pembayaran_ditolak', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::Dikonfirmasi]);
    $this->actingAs($b->user)->get('/pembayaran/'.$b->id)->assertForbidden();
});
```

- [ ] **Step 3: Jalankan — Expected: FAIL**

```bash
docker compose exec app php artisan test --filter="BookingPagesTest|PaymentUploadTest"
```

- [ ] **Step 4: Implementasi**

1. `StoreBookingRequest` (auth, `field_id` exists + field aktif, `tanggal` `date` + ≤ today+30, `jam_mulai`/`jam_selesai` regex `^\d{2}:\d{2}$`), pesan Indonesia; controller memanggil `BookingService::buat()`; tangani `SlotTidakTersediaException` → error validasi `jam_mulai` (pesan exception) supaya redirect-back memakai pesan Indonesia; sesi `sukses` = "Booking {kode} dibuat. Selesaikan pembayaran sebelum {expired_at}.".
2. `GET /booking/{field}`: render `SlotGrid` untuk `tanggal` (query) + bila `jam_mulai`/`jam_selesai` terisi → panel ringkasan (harga per jam, total via `PricingCalculator`) + tombol "Konfirmasi & Bayar" (POST ke `booking.store`).
3. `PembayaranController@show/upload`: instruksi `config('bank.*')` + nominal `total_harga` + countdown sederhana ke `expired_at` + form `UploadBuktiRequest` (lihat Aturan di Interfaces) + simpan file & transisi (Task 4) & log.
4. `RiwayatController` + `NotifikasiController` (daftar + tombol tandai dibaca → `dibaca = true`). **Buat `app/Policies/BookingPolicy.php`**: `view(User $u, Booking $b): bool` → `$u->id === $b->user_id || $u->role === Role::Admin` (auto-discovery tanpa pendaftaran manual); `RiwayatController@show` memakainya → pemilik 200, orang lain 403, tamu redirect login. Policy ini juga dipakai Task 10 (FileController).
5. `resources/views/pelanggan/jadwal.blade.php`: tombol "Pilih" → `route('booking.create', ['field' => $f, 'tanggal' => $tanggal, 'jam_mulai' => $slot->jamMulai, 'jam_selesai' => $slot->jamSelesai])`.
6. `.env.example` + `.env` lokal: `BANK_NAMA="BCA"`, `BANK_ATAS_NAMA="FutsalBook"`, `BANK_NO_REK="1234567890"` (README dicatat Task 12).

- [ ] **Step 5: Jalankan — Expected: PASS; suite penuh**

```bash
docker compose exec app php artisan test --filter="BookingPagesTest|PaymentUploadTest"
docker compose exec app composer test
```

- [ ] **Step 6: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: alur booking 4 langkah, unggah bukti (TC-05), riwayat, notifikasi in-app"
```

---

### Task 10: Admin — daftar booking, verifikasi pembayaran (TC-07), route file bukti

**Files:**
- Create: `app/Http/Controllers/Admin/{BookingController,PembayaranController}.php`, `app/Http/Controllers/FileController.php`, `resources/views/admin/{booking,pembayaran}/index.blade.php`
- Modify: `routes/web.php` (group `/admin`), `resources/views/layouts/navigation.blade.php` (menu admin: Dashboard, Booking, Pembayaran)
- Test: `tests/Feature/AdminVerificationTest.php`, `tests/Feature/UatBookingTest.php`

**Interfaces:**
- Consumes: `BookingStateMachine::transisi($b, Dikonfirmasi|Ditolak, 'admin', userId, alasan)` (Task 4), `BookingNotifier::kirim($b, 'dikonfirmasi'|'ditolak')` (Task 5).
- Produces: route `admin.booking.index` (`GET /admin/booking`), `admin.pembayaran.index` (`GET /admin/pembayaran` — hanya payment `menunggu_verifikasi`), `admin.pembayaran.setujui` (`POST /admin/pembayaran/{payment}/setujui`), `admin.pembayaran.tolak` (`POST .../tolak` + `alasan` required), `file.bukti` (`GET /file/bukti/{payment}`).
- Efek setujui: payment → `lunas` (`verified_by`, `verified_at`), booking → `dikonfirmasi`, `ActivityLog`, `BookingNotifier::kirim('dikonfirmasi')`. Efek tolak: payment → `ditolak` + `catatan`, booking → `ditolak` + `alasan`, log, notifikasi `'ditolak'` (slot otomatis terbuka karena status final).
- Policy: `BookingPolicy::view(User $u, Booking $b)` → `$u->id === $b->user_id || $u->role === Role::Admin`; `FileController` pakai policy `view` atas `$payment->booking`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/AdminVerificationTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;

it('admin_menyetujui_pembayaran_menjadi_dikonfirmasi_dengan_notifikasi', function () {   // TC-07
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    $p = $b->payments()->latest('id')->first();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $p))->assertRedirect();

    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas)
        ->and($p->fresh()->verified_by)->toBe($admin->id)
        ->and(App\Models\InAppNotification::where('user_id', $b->user_id)->where('judul', 'like', '%Dikonfirmasi%')->exists())->toBeTrue();
});

it('admin_menolak_pembayaran_dengan_alasan', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    $p = $b->payments()->latest('id')->first();
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.pembayaran.tolak', $p), ['alasan' => 'Bukti tidak terbaca'])
        ->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::Ditolak)
        ->and($b->fresh()->alasan)->toBe('Bukti tidak terbaca')
        ->and($p->fresh()->status)->toBe(PaymentStatus::Ditolak);
});

it('pelanggan_ditolak_dari_halaman_verifikasi', function () {                             // TC-06 lanjutan
    $p = Payment::factory()->create();
    $this->actingAs(User::factory()->create())->get('/admin/pembayaran')->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.pembayaran.setujui', $p))->assertForbidden();
});

it('file_bukti_hanya_admin_atau_pemilik', function () {
    $b = Booking::factory()->create();
    $p = $b->payments()->latest('id')->first();
    $p->update(['bukti_path' => 'bukti/uji.png']);
    $this->actingAs($b->user)->get(route('file.bukti', $p))->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get(route('file.bukti', $p))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('file.bukti', $p))->assertForbidden();
});
```

Catatan test 4: buat file fisiknya dulu (`Storage::disk('local')->put('bukti/uji.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))`) sebelum `update` path.

- [ ] **Step 2: Tulis test UAT alur penuh — `tests/Feature/UatBookingTest.php`** (spec §13 baris UAT)

```php
<?php

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Mail\BookingMail;
use App\Models\Field;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

it('alur_penuh_booking_sampai_dikonfirmasi', function () {
    Mail::fake();
    $field = Field::factory()->withOperatingHours()->create();
    $pelanggan = User::factory()->create();
    $admin = User::factory()->admin()->create();

    // 1. pelanggan booking lewat service (rute HTTP diuji di Task 9)
    $b = app(BookingService::class)->buat($pelanggan, $field, now()->addDay()->toDateString(), '10:00', '12:00');
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran);

    // 2. unggah bukti
    $this->actingAs($pelanggan)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->image('bukti.png')])
        ->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi);

    // 3. admin menyetujui
    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $b->payments()->latest('id')->first()))
        ->assertRedirect();

    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi);
    Mail::assertSent(BookingMail::class, fn (BookingMail $m) => $m->hasTo($pelanggan->email));
});
```

- [ ] **Step 3: Jalankan — Expected: FAIL** (`--filter="AdminVerificationTest|UatBookingTest"`)

- [ ] **Step 4: Implementasi**

Route dalam group `Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])` yang sudah ada. `PembayaranController@index` join booking terbaru; `setujui` → `Storage` tak diubah, transisi + update payment seperti Interfaces; `tolak` → `alasan` wajib (`required|max:500`). `FileController@bukti`: `abort_unless` path tidak null (404), policy `view`, kembalikan `Storage::disk('local')->response($payment->bukti_path, 'bukti-'.$payment->id, ['inline' => true])`. Tambahkan menu admin di `navigation.blade.php`.

- [ ] **Step 5: Jalankan — Expected: PASS**

```bash
docker compose exec app php artisan test --filter="AdminVerificationTest|UatBookingTest"
```

- [ ] **Step 6: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
git add -A && git commit -m "feat: verifikasi pembayaran admin (TC-07) + route file bukti ber-policy"
```

---

### Task 11: Adapter pembayaran — interface, fake Midtrans, webhook idempoten

**Files:**
- Create: `app/Domain/Payment/{PaymentGatewayInterface,GatewayPayment,MidtransGateway,FakeMidtransGateway,WebhookVerifier}.php`, `app/Http/Controllers/MidtransCallbackController.php`, `resources/views/midtrans/uji.blade.php`, `config/midtrans.php`
- Modify: `app/Providers/AppServiceProvider.php` (binding), `routes/web.php`, `resources/views/pelanggan/pembayaran.blade.php` (tombol "Bayar via Midtrans")
- Test: `tests/Feature/GatewayTest.php`

**Interfaces:**
- Consumes: `BookingStateMachine::transisi(..., 'sistem')`, `BookingNotifier` (Task 4–5).
- Produces:
  - `PaymentGatewayInterface::buatPembayaran(Payment $payment): GatewayPayment` → `GatewayPayment(string $orderId, string $redirectUrl)`.
  - `MidtransGateway` membuat Snap order dengan `transaction_details.order_id = $payment->order_id`, `expiry_seconds = 1800` (sama dengan batas 30 menit §6.4), `gross_amount = $payment->jumlah`, `customer_details` (email/nama pemilik booking) — request HTTP ke `config('midtrans.base_url')` dengan Basic auth `server_key:`; `FakeMidtransGateway` tidak memanggil jaringan (lihat binding berikut).
  - Binding: `server_key` kosong → `FakeMidtransGateway`, terisi → `MidtransGateway` (config `midtrans.server_key`, `client_key`, `https://app.sandbox.midtrans.com/snap/v1/transactions`).
  - `WebhookVerifier::sah(array $payload): bool` — `hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key')) === $payload['signature_key']`.
  - Route `POST /midtrans/callback` name `midtrans.callback` (tanpa auth): signature salah → **403**; payment sudah `lunas`/final → **200 tanpa perubahan** (idempoten); map: `settlement|paid` → payment `lunas` + booking `dikonfirmasi` (sistem) + notifier `'dikonfirmasi'`; `challenge` → payment `menunggu_verifikasi` + booking `menunggu_verifikasi`; `cancel|expire` → 200 tanpa transisi (aturan 30 menit jalan di Task 7). Selalu simpan `raw_response` (JSON payload) + `transaction_id`/`payment_type` bila ada.
  - Route `GET /midtrans/uji/{payment}` name `midtrans.uji` — **hanya aktif bila mode fake** (`abort(404)` bila `server_key` terisi): halaman dev berisi 3 tombol (**Sukses** → `settlement`, **Menunggu Verifikasi** → `challenge`, **Batalkan** → `cancel`) yang POST payload webhook ter-sign (perhitungan tanda tangan di sisi server, hidden field).
  - `POST /pembayaran/{booking}/midtrans` name `pembayaran.midtrans` → `buatPembayaran` → redirect `redirectUrl`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/GatewayTest.php`**

```php
<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;

function payload_webhook(array $payment, string $status, array $extra = []): array
{
    $payload = array_merge([
        'order_id' => $payment->order_id, 'status_code' => '200',
        'gross_amount' => (string) $payment->jumlah, 'transaction_status' => $status,
    ], $extra);
    $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'));
    return $payload;
}

function booking_dengan_order_midtrans(): Booking
{
    // BookingFactory sudah membuat 1 payment (afterCreating) — pakai itu, ubah metodenya
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $b->payments()->update(['metode' => PaymentMethod::Midtrans, 'order_id' => 'FB-261018-MIDT-1']);

    return $b;
}

it('webhook_signature_salah_ditolak_403', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $payload = payload_webhook($p->toArray(), 'settlement');
    $payload['signature_key'] = 'palsu';
    $this->postJson('/midtrans/callback', $payload)->assertForbidden();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguPembayaran);
});

it('settlement_mengonfirmasi_booking', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'settlement'))->assertOk();
    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas);
});

it('webhook_settlement_ganda_idempoten', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $payload = payload_webhook($p->toArray(), 'settlement');
    $this->postJson('/midtrans/callback', $payload)->assertOk();
    $this->postJson('/midtrans/callback', $payload)->assertOk();
    expect(App\Models\ActivityLog::where('aksi', 'booking.status')->count())->toBe(1)
        ->and($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi);
});

it('challenge_menahan_ke_menunggu_verifikasi', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'challenge'))->assertOk();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::MenungguVerifikasi);
});

it('fake_gateway_menghasilkan_url_halaman_uji', function () {
    $b = booking_dengan_order_midtrans();
    $r = app(\App\Domain\Payment\PaymentGatewayInterface::class)->buatPembayaran($b->payments()->first());
    expect($r->redirectUrl)->toContain('/midtrans/uji/');
    $this->get($r->redirectUrl)->assertOk();
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=GatewayTest`)

- [ ] **Step 3: Implementasi**

Sesuaikan pemakaian factory dengan cara Laravel (`has(...)`), isi `config/midtrans.php` (`server_key` => `env('MIDTRANS_SERVER_KEY')`, `client_key`, `base_url`), binding di `AppServiceProvider::register()`, controller callback sesuai tabel map di Interfaces (transisi selalu lewat `BookingStateMachine`, notifier hanya untuk `settlement` & `challenge` — challenge tidak mengirim notifikasi konfirmasi), view uji menyusun payload + `signature_key` via helper `WebhookVerifier::sah()` (hitung tanda tangan di sisi server dengan `config('midtrans.server_key')` yang kosong → string kosong, konsisten dengan verifikasi).

- [ ] **Step 4: Jalankan — Expected: PASS**

- [ ] **Step 5: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
git add -A && git commit -m "feat: adapter Midtrans (fake dulu) + webhook idempoten ber-signature SHA-512"
```

---

### Task 12: Seeder demo 3 lapangan + perbarui PROGRESS/README

**Files:**
- Create: `database/seeders/DemoSeeder.php`, `tests/Feature/DemoSeederTest.php`
- Modify: `database/seeders/DatabaseSeeder.php`, `docs/PROGRESS.md`, `README.md`

**Interfaces:**
- Consumes: semua model & enum Plan A; path file `bukti/` (Task 9/10).
- Produces: `DemoSeeder` dapat dijalankan `php artisan db:seed --class=DemoSeeder` idempoten-bermakna (jalankan setelah `migrate:fresh --seed`); `DatabaseSeeder` memanggil `AdminUserSeeder` lalu `DemoSeeder`.

Isi seeder (spec §14, disesuaikan lingkup Plan B):
- 2 pelanggan: `budi@futsalbook.test` dan `siti@futsalbook.test`, password `password`.
- 3 lapangan `aktif` (`foto` NULL → view memakai placeholder), jam operasional 7 hari **08:00–23:00**.
- Tarif per lapangan (2 tipe hari × 2 rentang = 4 baris/lapangan, **12 baris total**, tanpa celah 08:00–23:00): kerja 08–18 `100000`, 18–23 `150000` (prime time); akhir_pekan 08–18 `150000`, 18–23 `200000`.
- 1 booking untuk **tiap** status (7 booking) atas nama pelanggan demo, tanggal besok–7 hari ke depan, langsung dibuat via Eloquent (seeder memang melewati mesin status — data demo), masing-masing dengan payment yang cocok (`belum_dibayar`/`menunggu_verifikasi`/`lunas`/…).
- 1 payment `menunggu_verifikasi` berisi file bukti nyata: `Storage::disk('local')->put('bukti/demo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))` → set `bukti_path` = `bukti/demo.png`.
- 3 `activity_logs` contoh via `ActivityLog::record(...)`.

- [ ] **Step 1: Tulis test gagal — `tests/Feature/DemoSeederTest.php`**

```php
<?php

it('seeder_demo_membuat_data_lengkap_untuk_presentasi', function () {
    $this->seed(Database\Seeders\DemoSeeder::class);
    expect(App\Models\Field::where('status', 'aktif')->count())->toBe(3)
        ->and(App\Models\Field::count())->toBe(3);
    expect(App\Models\Field::first()->operatingHours)->toHaveCount(7);
    expect(App\Models\Pricing::count())->toBe(12);              // 3 lapangan × 2 tipe × 2 rentang
    expect(App\Models\User::where('email', 'budi@futsalbook.test')->exists())->toBeTrue();
    foreach (App\Enums\BookingStatus::cases() as $status) {
        expect(App\Models\Booking::where('status', $status)->exists())->toBeTrue();
    }
    expect(App\Models\Payment::whereNotNull('bukti_path')->exists())->toBeTrue();
});
```

- [ ] **Step 2: Jalankan — Expected: FAIL** (`--filter=DemoSeederTest`)

- [ ] **Step 3: Implementasi `DemoSeeder`** sesuai blok Interfaces di atas; daftarkan di `DatabaseSeeder::run()` setelah `AdminUserSeeder`.

- [ ] **Step 4: Jalankan — Expected: PASS + demo end-to-end**

```bash
docker compose exec app php artisan test --filter=DemoSeederTest          # PASS
docker compose exec app php artisan migrate:fresh --seed                  # sukses
curl -s http://localhost:8000/ | grep -c "Lapangan"                       # >= 3 (beranda terisi)
docker compose exec app composer test                                     # seluruh suite
```

- [ ] **Step 5: Perbarui `docs/PROGRESS.md` + `README.md`**

`PROGRESS.md`: baris **Status terakhir** → Plan B selesai (task, suite, commit), **Titik lanjut** → tulis **Plan C (Admin & Pembayaran lanjutan)**; tabel langkah #13 → ✅ untuk Plan B; daftar "Isi Plan B yang sudah jadi" + "Plan C akan menambah" (CRUD lapangan/jadwal/tarif/blokir, booking manual, batal/reschedule, e-ticket, laporan). `README.md`: URL 8000, Mailpit 8025, akun demo + admin, perintah `docker compose exec app …`.

- [ ] **Step 6: Mutu + Commit**

```bash
docker compose exec app composer lint:fix && docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
git add -A && git commit -m "feat: seeder demo 3 lapangan + booking tiap status; docs: status Plan B"
```

---

## Definition of Done (Plan B)

- [ ] `docker compose up -d --build` → app 8000, Mailpit 8025, scheduler/queue/db/node Up
- [ ] Tamu bisa buka `/` (beranda), `/lapangan`, `/jadwal` tanpa login; pilih slot → booking → halaman pembayaran berisi instruksi rekening
- [ ] TC-01…TC-07 lulus (TC-06 sudah ada sejak Plan A); TC-03 ada di `tests/Concurrency`
- [ ] Upload bukti >2 MB / ekstensi salah ditolak; bukti hanya bisa dibuka admin/pemilik
- [ ] `bookings:expire` terjadwal tiap menit; booking lewat 30 menit → `kedaluwarsa` + slot terbuka + notifikasi
- [ ] Email notifikasi masuk Mailpit; notifikasi in-app tercatat di `/notifikasi`
- [ ] `migrate:fresh --seed` → beranda terisi 3 lapangan, admin + 2 pelanggan demo, booking contoh tiap status
- [ ] `docker compose exec app composer lint` · `composer analyse` · `composer test` lulus semua
- [ ] `docs/PROGRESS.md` diperbarui + commit
