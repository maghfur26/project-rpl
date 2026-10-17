# Spec Desain — FutsalBook

**Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web**
Tanggal: 2026-10-17 · Status: menunggu review user · Jalur: arsitektural (brainstorming)
Sumber otoritatif: `docs/PRD.md` (tujuan & prioritas), `docs/SRS.md` (**detail teknis menang bila konflik**), `docs/PROGRESS.md` (riwayat keputusan).

---

## 1. Ringkasan

Aplikasi web **FutsalBook** untuk pelanggan memesan lapangan futsal secara mandiri 24 jam dan admin mengelola lapangan, jadwal, tarif, pembayaran, dan laporan dalam satu sistem. Sasaran PRD: 0 double booking/bulan, pemesanan < 3 menit, verifikasi bayar < 1 jam, >80% booking via sistem, halaman < 3 detik, uptime ≥ 99%.

Arah teknis: **monolith Laravel (Pendekatan 1)** — ketersediaan slot **dihitung dinamis** (tanpa tabel slot), anti-double-booking lewat transaksi + lock per lapangan, dibuktikan dengan test konkurensi.

## 2. Lingkup

**Masuk:** F-01…F-17 semua (termasuk promo, ulasan, booking berulang); transfer manual + verifikasi admin; **Midtrans** (lihat §2.1); notifikasi in-app + email; dashboard/laporan/ekspor; e-ticket; RBAC.

**Keluar (tetap PRD v1.0):** aplikasi native, multi-cabang/multi-tenant, turnamen/matchmaking/sewa perlengkapan.

### 2.1 Deviasi dari PRD yang sudah disetujui user

| Deviasi | Alasan |
|---|---|
| Integrasi **payment gateway (Midtrans)** masuk lingkup | Keputusan user; PRD menaruhnya di Fase 3 / luar v1.0 |
| F-15/F-16/F-17 (Fase 3, tanpa spesifikasi SRS) **dikerjakan** | Keputusan user; spesifikasi = §10 doc ini |

## 3. Keputusan terkunci (hasil klarifikasi user)

| Aspek | Keputusan |
|---|---|
| Stack | Laravel **13.x (v13.37, PHP ^8.3)** + **Breeze 2.4** (Blade) + Tailwind; fallback Laravel 12 bila ada hambatan kompatibilitas |
| DB | **MySQL 8** |
| Menjalankan | Docker Compose (lihat §4.2) |
| Peran | `pelanggan`, `admin` (Pemilik digabung Admin) |
| Antarmuka admin | Blade biasa + RBAC sendiri (tanpa Filament) |
| Pengujian | TDD penuh **Pest** (unit, feature, konkurensi, gateway, UAT) |
| Midtrans | Adapter + **fake gateway dulu**, keys via `.env` menyusul |
| Email | In-app + email; dev via **Mailpit**; SMTP asli via `.env` |
| Git | Init sejak awal, commit bertahap konvensional |
| Bahasa/UI | Bahasa Indonesia; zona `Asia/Jakarta`; format `Rp 75.000` |

## 4. Arsitektur

### 4.1 Pola & struktur

Monolith berlapis: `routes → Controller (tipis) → FormRequest/Policy → Service (domain) → Model Eloquent`. Logika domain tidak ada di controller; tidak ada query raw di view.

```
app/
  Domain/Booking/        BookingStateMachine.php, SlotGrid.php, BookingService.php, ExpiryService.php
  Domain/Pricing/         PricingCalculator.php, PricingValidator.php
  Domain/Payment/         PaymentGatewayInterface.php, MidtransGateway.php, FakeMidtransGateway.php,
                          WebhookVerifier.php
  Http/Controllers/       (publik, pelanggan, admin/Admin/*)
  Http/Requests/          (validasi berbahasa Indonesia)
  Models/  Jobs/  Console/Commands/
database/migrations/  factories/  seeders/
resources/views/      (layouts, pelanggan/*, admin/*, auth/*)
tests/Unit/  tests/Feature/  tests/Concurrency/
```

Mutu kode: **Pint** (PSR-12), **Larastan** (level tinggi), **Pest** → `composer lint`, `composer test`. Semua file HTML/pesan error berbahasa Indonesia.

### 4.2 Docker Compose (6 service)

| Service | Image | Peran |
|---|---|---|
| `nginx` | nginx:alpine | serve `public/`; `client_max_body_size 3m` (selaras batas 2 MB) |
| `app` | php:8.3-fpm + ekstensi pdo_mysql, gd/mbstring, zip | aplikasi |
| `scheduler` | image `app` | loop `php artisan schedule:run` (tiap menit) |
| `queue` | image `app` | `php artisan queue:work --tries=3` |
| `db` | mysql:8 | volume data, healthcheck |
| `mailpit` | axllent/mailpit | SMTP dev :1025, UI :8025 |

Queue driver: **database**. HTTPS diserahkan ke hosting bila deploy (SRS §2.5); lokal HTTP.

### 4.3 Kerahasiaan

`.env` tidak di-commit (APP_KEY, kunci Midtrans, SMTP, kredensial DB). File bukti bayar & foto lapangan disimpan di `storage/app/private/**` — diunduh lewat route ber-auth (bukan path publik).

## 5. Model data

9 entitas SRS §6.1 dipertaharan (nama kolom SRS = nama kolom tabel), plus kolom tambahan & 2 tabel baru. Semua tabel punya `created_at`/`updated_at` kecuali `activity_logs` (append-only, `created_at` saja).

### 5.1 users
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT PK | |
| nama | VARCHAR(100) | |
| email | VARCHAR(150) UNIQUE | validasi format + unik (SRS-F-02) |
| no_hp | VARCHAR(20) | format Indonesia (08xx / 628xx), divalidasi FormRequest |
| password_hash | VARCHAR(255) | bcrypt (SRS-F-04, NF-03) |
| role | ENUM('pelanggan','admin') | default `pelanggan` |
| status | ENUM('aktif','nonaktif') | nonaktif = admin SRS-F-34; login ditolak bila nonaktif |
| remember_token, timestamps | | kolom bawaan Breeze |

### 5.2 fields (lapangan)
`id`, `nama` VARCHAR(100), `jenis_lantai` VARCHAR(50), `deskripsi` TEXT, `foto` VARCHAR(255) NULL (path privat), `status` ENUM('aktif','nonaktif'), timestamps.
**Aturan:** punya riwayat booking → hanya boleh dinonaktifkan, tidak dihapus (SRS §6.3).

### 5.3 operating_hours
`id`, `field_id` FK→fields (cascade), `hari` TINYINT (1=Senin … 7=Minggu), `jam_buka` TIME NULL, `jam_tutup` TIME NULL, UNIQUE(`field_id`,`hari`).
**Selalu ada 7 baris per lapangan; NULL = hari tutup.**

### 5.4 pricing
`id`, `field_id` FK, `tipe_hari` ENUM('kerja','akhir_pekan'), `jam_mulai` TIME, `jam_selesai` TIME, `harga_per_jam` INT UNSIGNED, CHECK(jam_selesai > jam_mulai), index(`field_id`,`tipe_hari`).
**Aturan simpan (SRS-F-10 + disiplin data):** untuk setiap lapangan, rentang per `tipe_hari` **tidak boleh tumpang tindih dan wajib menutupi seluruh jam operasional** hari bertipe itu — form admin menolak celah/overlap (tanpa celah → `PricingCalculator` selalu bisa menghitung, SRS-F-14). Akhir pekan = Sabtu & Minggu.

### 5.5 bookings
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT PK | |
| kode_booking | VARCHAR(20) UNIQUE | format `FB-YYMMDD-XXXX` (SRS-F-17) |
| user_id | FK→users | pemilik booking (walk-in punya akun: dipilih/buat cepat oleh admin, SRS-F-19) |
| field_id | FK→fields | index (`field_id`,`tanggal`) |
| tanggal | DATE | maksimal H+30 (asumsi §16) |
| jam_mulai, jam_selesai | TIME | kelipatan 1 jam, sejajar grid (BR-02) |
| subtotal | BIGINT UNSIGNED | harga sewa sebelum diskon |
| diskon | BIGINT UNSIGNED | default 0 (dari promo, §10) |
| total_harga | BIGINT UNSIGNED | **= subtotal − diskon** (yang dibayar) |
| status | ENUM | `menunggu_pembayaran`, `menunggu_verifikasi`, `dikonfirmasi`, `selesai`, `ditolak`, `dibatalkan`, `kedaluwarsa` |
| expired_at | DATETIME NULL | hanya saat `menunggu_pembayaran`, = created_at + 30 menit |
| promo_id | FK→promos NULL | |
| alasan | TEXT NULL | penolakan/pembatalan |
| sumber | ENUM('online','manual') | default `online` |
| created_by | FK→users | pembuat record (pelanggan sendiri atau admin) |
| timestamps | | |

Index: (`field_id`,`tanggal`), `status`, `expired_at`, `user_id`, `kode_booking` UNIQUE.
**Booking `Selesai` tidak dapat diubah/dihapus** (SRS §6.3).

### 5.6 payments (1:N — percobaan bayar)
`id`, `booking_id` FK (cascade), `metode` ENUM('manual_transfer','midtrans'), `jumlah` BIGINT UNSIGNED, `bukti_path` VARCHAR(255) NULL, `status` ENUM('belum_dibayar','menunggu_verifikasi','lunas','ditolak','dikembalikan') (SRS-F-27), `verified_by` FK users NULL, `verified_at` DATETIME NULL, `catatan` TEXT NULL,
tambahan gateway: `order_id` VARCHAR(64) UNIQUE NULL, `transaction_id` VARCHAR(64) NULL, `payment_type` VARCHAR(32) NULL, `paid_at` DATETIME NULL, `raw_response` JSON NULL.
**Aturan:** status booking selalu mengikuti **payment terakhir** booking; `jumlah` = `total_harga` booking saat pembayaran dibuat.

### 5.7 blocked_slots (SRS-F-11)
`id`, `field_id` FK, `tanggal` DATE, `jam_mulai`, `jam_selesai` TIME, `alasan` VARCHAR(255), `created_by` FK users, `created_at`. Index (`field_id`,`tanggal`). Hanya admin (BR-07).

### 5.8 notifications (SRS-F-28)
`id`, `user_id` FK (cascade), `judul` VARCHAR(150), `pesan` TEXT, `dibaca` BOOLEAN default false, `created_at`.

### 5.9 activity_logs (SRS-NF-13)
`id`, `user_id` FK NULL (NULL = sistem/scheduler), `aksi` VARCHAR(50), `detail` JSON, `created_at`.
Wajib dicatat: verifikasi bayar, ubah tarif, batalkan booking, blokir slot, input booking manual, ubah status apa pun, reschedule.

### 5.10 promos (F-15 — tabel baru)
`id`, `kode` VARCHAR(30) UNIQUE, `tipe` ENUM('persen','nominal'), `nilai` INT UNSIGNED, `kuota` INT UNSIGNED NULL (NULL = tanpa batas), `terpakai` INT UNSIGNED default 0, `mulai_berlaku` DATETIME, `berakhir` DATETIME, `status` ENUM('aktif','nonaktif'), `created_by` FK, timestamps.

### 5.11 reviews (F-16 — tabel baru)
`id`, `booking_id` UNIQUE FK, `field_id` FK, `user_id` FK, `rating` TINYINT (1–5), `komentar` TEXT, timestamps.

### 5.12 Relasi (SRS §6.2 + tambahan)
`users 1:N bookings` · `fields 1:N bookings` · `fields 1:N operating_hours & pricing & blocked_slots & reviews` · `bookings 1:N payments` · `users 1:N notifications & activity_logs` · `bookings 1:1 reviews (opsional)` · `promos 1:N bookings`.

## 6. Domain & aturan bisnis

### 6.1 Grid slot (SRS-F-12, PRD US-02)
`SlotGrid::forField(field, tanggal)` menghasilkan daftar slot 1 jam dari `operating_hours` hari itu, lalu menandai status tiap slot:

| Status | Sumber |
|---|---|
| **Diblokir** | rentang `blocked_slots` |
| **Terpesan** | ditutupi booking status `dikonfirmasi`/`selesai` |
| **Ditahan** | ditutupi booking `menunggu_pembayaran`/`menunggu_verifikasi` |
| **Tersedia** | selain di atas (dan jam belum lewat) |

Slot lampau (jam mulai sudah lewat hari ini) tidak bisa dipilih (SRS-F-16, BR-06). Harga per slot = `PricingCalculator` (tipe_hari × rentang tarif). Total = Σ harga slot yang dipilih − diskon promo.

### 6.2 Mesin status (satu pintu: `BookingStateMachine::transition()`)

| Dari | Ke | Pemicu | Aktor | Efek samping |
|---|---|---|---|---|
| menunggu_pembayaran | menunggu_verifikasi | bukti transfer diunggah | pelanggan | payment `menunggu_verifikasi` |
| menunggu_pembayaran | dikonfirmasi | webhook `settlement` Midtrans | sistem | payment `lunas` |
| menunggu_pembayaran | menunggu_verifikasi | webhook `challenge` | sistem | payment `menunggu_verifikasi` |
| menunggu_pembayaran | kedaluwarsa | lewat `expired_at` | scheduler | slot dibuka, kembali promo (§10), notifikasi |
| menunggu_pembayaran | dibatalkan | pelanggan | pelanggan | slot dibuka (H-1 saja) |
| menunggu_verifikasi | dikonfirmasi | admin menyetujui (bukti transfer / info gateway `challenge`) | admin | payment `lunas` |
| menunggu_verifikasi | ditolak | admin menolak + alasan | admin | payment `ditolak`, slot dibuka, notifikasi |
| dikonfirmasi | selesai | admin tandai (kode booking) | admin | ulasan dibuka (F-16) |
| dikonfirmasi | dibatalkan | admin membatalkan | admin | payment `dikembalikan`, slot dibuka |
| ditolak / dibatalkan / kedaluwarsa / selesai | — | **final** | — | — |

Transisi di luar tabel = exception → ditolak (mengamankan SRS-F-26 & test keamanan status). Semua transisi mencatat `activity_logs` + notifikasi.

**Reschedule (SRS-F-22):** booking non-final, **tanggal booking > hari ini (H-1)**, slot tujuan kosong → kolom `tanggal/jam_*` diubah dalam transaksi atomik (lock lapangan lama **dan** tujuan, urut `field_id` untuk menghindari deadlock) + log + notifikasi.
**Pembatalan (SRS-F-21):** sama — hanya sebelum hari-H.
**Booking manual admin (SRS-F-19, BR-07):** input lapangan/tanggal/jam/pelanggan → **langsung `dikonfirmasi`** + payment `lunas` (metode `manual_transfer`, catatan "dibayar di lokasi"), tanpa `expired_at` (walk-in membayar di tempat).

### 6.3 Anti-double-booking (SRS-F-15, NF-08)
Dalam **satu transaksi**: `SELECT id FROM fields WHERE id=? FOR UPDATE` (kunci per lapangan) → cek tidak ada booking **aktif** (`menunggu_pembayaran`…`dikonfirmasi`) dengan rentang tumpang tindih pada (`field_id`,`tanggal`) → insert → commit. Karena MySQL tak punya unique-index parsial, lock-per-lapangan adalah mekanismenya; **TC-03 (dua koneksi bersamaan) membuktikan hanya satu yang menang**. Lock dalam urutan `field_id` naik saat reschedule.

### 6.4 Kedaluwarsa (SRS-F-18, UC-17) — dua lapis
1. Command `bookings:expire` tiap menit (service `scheduler`): pilih `menunggu_pembayaran AND expired_at <= now()` → transaksi → `kedaluwarsa`, slot dibuka, promo dikembalikan, notifikasi + log.
2. Cek lazy saat `SlotGrid` dihitung: booking lewat `expired_at` dianggap kedaluwarsa (slot tetap tampil tersedia walau scheduler telat).

### 6.5 Aturan lain (PRD BR / SRS §7.2)
- Durasi minimal 1 jam, kelipatan 1 jam → melekat pada grid 1 jam (BR-02).
- Tarif beda hari kerja/akhir pekan/prime time (BR-04) → `pricing.tipe_hari` + rentang jam.
- Booking untuk waktu lampau ditolak (BR-06); maksimal H+30 (§16).
- Hanya admin: blokir slot, input manual (BR-07) → middleware `role:admin`.

## 7. Rute & halaman (SRS §4.1)

| Akses | Rute | Halaman |
|---|---|---|
| publik | `/` `/lapangan` `/lapangan/{id}` `/jadwal` | beranda, daftar & detail lapangan (rating F-16), jadwal slot |
| auth (Breeze) | `/login` `/register` `/password/*` | autentikasi; **tanpa verifikasi email** (tak disyaratkan SRS) |
| pelanggan | `/booking/{field}` `/pembayaran/{booking}` `/riwayat` `/riwayat/{booking}` `/e-ticket/{kode}` `/profil` `/notifikasi` | 4 langkah booking, bayar, riwayat, e-ticket, profil, notif in-app |
| pelanggan (aksi) | `POST /booking`, `POST /booking/{b}/batal`, `POST /booking/{b}/reschedule`, `POST /booking/{b}/ulasan`, `POST /booking/berulang`, `POST /promo/cek` | semua lewat Policy + FormRequest |
| admin `/admin/**` | dashboard · lapangan (CRUD) · jam-operasional · tarif · slot/blokir · booking (list, manual, konfirmasi/tolak/batal/selesai) · pembayaran (verifikasi) · pelanggan · laporan (+ekspor) · promo · ulasan (lihat/hapus) | middleware `auth` + `role:admin` |
| gateway | `POST /midtrans/callback` (tanpa auth, wajib signature) | webhook |
| file | `GET /file/{jenis}/{id}` | unduh bukti bayar/foto (Policy: admin atau pemilik booking) |

Pelanggan membuka `/admin/**` → **403 (TC-06)**. Halaman utama pelanggan persis daftar SRS §4.1.

## 8. Pembayaran

### 8.1 Transfer manual (SRS-F-23…25, UC-12)
Instruksi rekening tujuan (dikonfigurasi admin/`.env`) + nominal `total_harga` → unggah bukti (JPG/PNG/PDF ≤ 2 MB; divalidasi tipe + ukuran, SRS-NF-06) → `menunggu_verifikasi` → admin setujui/tolak+alasan (UC-12) → mesin status (§6.2). Target operasional PRD: verifikasi < 1 jam.

### 8.2 Midtrans Snap (adapter)
1. Saat konfirmasi booking user memilih metode `midtrans` → `PaymentGatewayInterface::createPayment(booking)` → `MidtransGateway` membuat Snap order (`transaction_details.order_id = kode_booking + "-" + percobaan`, `expiry_seconds = 1800`, sesuai batas 30 menit) → simpan `payments.order_id` → tampilkan Snap (client key) via JS.
2. **Webhook** `/midtrans/callback`: verifikasi signature **SHA-512** (`order_id + status_code + gross_amount + server_key`) → **idempoten** (order sudah `lunas`/final → abaikan; selalu simpan `raw_response`) → map status (§6.2): `settlement/paid` → lunas + booking `dikonfirmasi`; `challenge` → `menunggu_verifikasi`; `cancel/expire` → biarkan aturan 30 menit bekerja.
3. `FakeMidtransGateway` dipakai test & dev tanpa keys: memutar sukses/gagal/challenge/webhook-ganda. `.env` kosong → mode fake dengan peringatan jelas di dashboard.

## 9. Notifikasi & antrean

Event → job `SendBookingNotification` (queue `database`, retry 3) → tulis `notifications` + kirim email (Mailpit/SMTP).
Peristiwa: booking dibuat (kode + instruksi bayar), dikonfirmasi, ditolak (+alasan), dibatalkan, kedaluwarsa, **pengingat 5 menit sebelum expired**, reschedule berhasil.

## 10. Fitur Could (spesifikasi di doc ini — SRS tidak mengaturnya)

**F-15 Promo** — admin CRUD `promos`. Pelanggan memasukkan kode saat konfirmasi (langkah 3): validasi aktif, masa berlaku, sisa kuota. **Booking yang memakai promo terkunci ke metode transfer manual** (pada langkah 4 hanya opsi manual yang ditawarkan; Midtrans tidak muncul) — tanpa penebakan status di kemudian hari. Kuota **direserve saat booking dibuat** (`terpakai +1`) dan **dikembalikan** saat booking ditolak/dibatalkan/kedaluwarsa. `diskon` = persen (dibatasi 100%) atau nominal (dibatasi subtotal).

**F-16 Ulasan** — tombol di Riwayat hanya untuk booking `selesai` yang belum diulas (unique `booking_id`). Rating 1–5 + komentar. Rata-rata rating tampil di daftar/detail lapangan.

**F-17 Booking berulang** — form: lapangan, hari (mingguan), jam, jumlah minggu **2–12** → satu transaksi membuat N booking (`sumber=online`), masing-masing kode & `expired_at` +30 menit sendiri → **atomik: semua dibuat atau tidak sama sekali** (slot dicek dulu untuk seluruh rentang sebelum insert). **Dibayar per booking** — trade-off sadar agar skema `payments` tetap 1:N sederhana; riwayat menampilkan booking terpisah.

## 11. Dashboard, laporan, e-ticket

- **Dashboard (SRS-F-30):** booking hari ini, menunggu verifikasi, pendapatan bulan berjalan, okupansi hari ini (% slot terisi). Semua turunan query booking — tanpa tabel agregat.
- **Jadwal admin (SRS-F-31):** tabel harian & mingguan per lapangan (termasuk slot diblokir).
- **Laporan (SRS-F-32):** filter harian/bulanan/rentang tanggal → jumlah booking, pendapatan (payment `lunas`), okupansi, pembatalan.
- **Ekspor (SRS-F-33):** **PDF** via `barryvdh/laravel-dompdf` dan **CSV** (dibuka di Excel) — tanpa `maatwebsite/excel`.
- **E-ticket (SRS-F-29):** `/e-ticket/{kode}` ringkasan + kode booking, layout `@media print` (tanpa QR — cukup kode, sesuai PRD F-14).

## 12. Keamanan & non-fungsional (mapping SRS-NF)

| NF | Implementasi |
|---|---|
| NF-01 kinerja | query slot terindeks, view kompak; target < 3 dtk / cek slot < 2 dtk |
| NF-02 100 pengguna | stateless per-request + index; diuji tidak dengan load test otomatis (dicatat sebagai batas) |
| NF-03 | bcrypt (Breeze), HTTPS saat deploy |
| NF-04 | CSRF (middleware bawaan), escaping Blade `{{ }}`, query builder terikat parameter (Eloquent) |
| NF-05 | middleware `role:admin` + Policy; sesi kedaluwarsa bawaan Laravel |
| NF-06 | validasi tipe/ukuran file saat upload + penamaan acak |
| NF-07 | `docker compose` healthcheck; backup DB = dump terjadwal (dokumentasi di README) |
| NF-08 | transaksi + lock (§6.3) |
| NF-09 | alur booking 4 langkah, pesan jelas → target < 5 menit tanpa panduan |
| NF-10 | Tailwind responsif desktop/tablet/mobile |
| NF-11 | MVC, Pint, Larastan, README |
| NF-12 | konfigurasi penuh lewat `.env` |
| NF-13 | `activity_logs` (§5.9) |

## 13. Pengujian (Pest, TDD)

Ditulis **sebelum** implementasi tiap unit; `composer test` + `composer lint` wajib lulus.

| Lapis | Cakupan | Menutup |
|---|---|---|
| `tests/Unit` | `PricingCalculator` (kerja/akhir pekan/prime time), `PricingValidator` (celah & overlap ditolak), `BookingStateMachine` (semua transisi sah/ditolak), `SlotGrid` (4 status), hitung diskon promo, format rupiah | SRS §8 unit |
| `tests/Feature` | registrasi/login/RBAC, alur booking penuh, unggah bukti, verifikasi admin, reschedule/batal H-1, CRUD admin, blokir slot, laporan + ekspor, promo/ulasan/berulang, e-ticket | TC-01, TC-02, TC-04, TC-05, TC-06, TC-07 + UC-01…UC-18 |
| `tests/Concurrency` | TC-03: dua koneksi DB dalam satu test booking slot sama → hanya satu insert sukses | SRS-NF-08 |
| `tests/Feature/Gateway` | `FakeMidtransGateway`: sukses → dikonfirmasi; challenge → menunggu verifikasi; expire → kedaluwarsa; **webhook ganda idempoten**; signature salah → 403 | SRS-F-26 |
| UAT | satu skenario per use case utama (registrasi → booking → bayar → verifikasi → selesai; alur admin) | SRS §8 UAT |

## 14. Seeding demo (`php artisan db:seed`)

1 admin (`admin@futsalbook.test`), 2 pelanggan, **3 lapangan** (foto placeholder), jam operasional 7 hari, tarif kerja/akhir pekan + prime time 18:00–23:00, booking contoh di tiap status, 1 payment berisi bukti contoh, 1 promo aktif, 1 ulasan, beberapa `activity_logs` — dashboard langsung terisi saat demo dosen.

## 15. Keterlacakan PRD → SRS → spec

| PRD | SRS | Spec |
|---|---|---|
| F-01 registrasi/login | SRS-F-01…07 | §7 (Breeze + RBAC) |
| F-02/F-03 lapangan, jadwal, tarif | SRS-F-08…11 | §5.2–5.4, §7 |
| F-04 ketersediaan | SRS-F-12 | §6.1 |
| F-05 booking | SRS-F-13,14,17 | §6.1, §6.2 |
| F-06 anti double booking | SRS-F-15,16 + NF-08 | §6.3 |
| F-07 pembayaran | SRS-F-23…27 | §8 |
| F-08 booking admin | SRS-F-19,25,31 | §6.2, §7, §11 |
| F-09 riwayat | SRS-F-20 | §7 |
| F-10/F-11 batal & reschedule | SRS-F-21,22 | §6.2 |
| F-12 notifikasi | SRS-F-28 | §9 |
| F-13 dashboard/laporan | SRS-F-30…33 | §11 |
| F-14 e-ticket | SRS-F-29 | §11 |
| F-15/16/17 | *(tidak ada di SRS)* | §10 |
| — | SRS-F-34 kelola pelanggan | §7 (admin: lihat/cari/nonaktifkan) |

## 16. Asumsi & keputusan terbuka

1. **Booking maksimal H+30 hari** ke depan (angka tunggal, mudah diubah).
2. Booking berulang **dibayar per booking** (§10) — tanpa pembayaran gabungan.
3. E-ticket **tanpa QR** (kode booking saja).
4. Verifikasi email registrasi **tidak diaktifkan** (tak disyaratkan SRS; ditambah bila diminta).
5. Booking manual walk-in langsung `dikonfirmasi` + `lunas` (bayar di lokasi).
6. Metrik PRD "verifikasi < 1 jam" **tidak punya padanan SRS-NF** → dijadikan target operasional yang terlihat di dashboard, bukan mekanisme teknis.
7. Kunci Midtrans belum ada → fake gateway dulu (§3); mengisi `.env` = satu-satunya langkah untuk aktif sungguhan.
8. Versi pin: Laravel 13.x + Breeze 2.4 (cek saat scaffold; fallback Laravel 12).
