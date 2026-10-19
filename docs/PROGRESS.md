# PROGRESS — FutsalBook (Sistem Booking Lapangan Futsal)

> **File ini adalah penanda kelanjutan kerja.** Baca file ini lebih dulu untuk melanjutkan proses dari titik terakhir.
> Sumber detail: `docs/PRD.md` (8 halaman) dan `docs/SRS.md` (13 halaman) — sudah diekstrak penuh & diverifikasi kata-per-kata.

**Status terakhir:** **Plan B (Booking Domain) — Task 1–12 selesai dieksekusi & lolos review per task** di branch `feat/plan-b-booking-domain`: commit `555a64f`…`78ba10a`, suite **95 passed** (254 assertions), lint + Larastan bersih, `migrate:fresh --seed` terisi 3 lapangan + booking tiap status.
**Titik lanjut:** **final whole-branch review** Plan B (rentang `0c90c1a..HEAD`) → perbaiki temuan Critical/Important → lalu tulis & eksekusi **Plan C (Admin & Pembayaran lanjutan)**. **Saat resume: baca dulu ledger eksekusi `.superpowers/sdd/2026-10-18-plan-b-booking-domain/progress.md`** (ruling, deviasi, Minor yang ditunda per task).

**Cara menjalankan (singkat):** `docker compose up -d --build` → **6 service** (app `php artisan serve` **port 8000**, node 5173, db MySQL host **3307**, `scheduler`, `queue`, `mailpit`); app `http://localhost:8000`, Mailpit `http://localhost:8025` (SMTP 1025), `APP_URL=http://localhost:8000`; migrasi+seeder: `docker compose exec app php artisan migrate:fresh --seed` (akun admin: `admin@futsalbook.test` / `password`); uji: `docker compose exec app composer test`; mutu: `docker compose exec app composer lint|analyse` (host butuh `php8.3+`).

**Isi Plan A yang sudah jadi:** skema database lengkap (users dengan `nama`/`no_hp`/`role`/`status`, lapangan, jam operasional, tarif, booking/payment, promos/reviews/notifications/activity_logs); autentikasi Breeze berbahasa Indonesia (`APP_LOCALE=id` + `lang/id/`), registrasi dengan validasi nomor HP `08xx`/`628xx`, blokir login akun nonaktif; RBAC middleware `role` (alias, 403 "Akses ditolak."), route + view skeleton `/admin/dashboard`, seeder admin; kolom password fisik `password_hash` dengan alias tulis `password` di model.

**Plan B — status per task (metode subagent-driven: implementer → reviewer per task, TDD):**

| # | Task | Status | Komit | Review |
|---|---|---|---|---|
| 1 | Infra compose: `scheduler`, `queue`, `mailpit`, `init-test.sql`, `APP_URL` 8000 | ✅ | `555a64f`, `5788662` | Approved (0/0/4 Minor) |
| 2 | Domain pricing: `DayType::forDate`, `PricingCalculator`, `PricingValidator` | ✅ | `b624839` | Approved (0/0/3 Minor) |
| 3 | `SlotStatus`, DTO `Slot`, `SlotGrid` (grid 1 jam, lazy expiry) | ✅ | `2b26acb` | Approved (0/0/4 Minor) |
| 4 | `BookingStateMachine` (matriks + aktor + activity log) | ✅ | `87fedc1` | Approved (0/0/3 Minor) |
| 5 | Notifikasi: job queue, mailable, `BookingNotifier` (judul dipin) | ✅ | `f3c07ba` (+ fix `3881a17` pesan kedaluwarsa) | Approved (0/0/3 Minor) |
| 6 | `BookingService` atomik lock per lapangan, TC-01/02/03 | ✅ | `320019c` + fix `b4791e5` (TC-03 decisif) | Needs fixes → **Approved** |
| 7 | `ExpiryService` + command `bookings:expire` tiap menit, TC-04 | ✅ | `ddd8f25` | Approved (1 Important → difix lintas-task) |
| 8 | Beranda publik + daftar/detail/jadwal + navigasi role-aware | ✅ | `728c13b` | Approved (0/0/7 Minor) |
| 9 | Alur booking 4 langkah, upload bukti, riwayat, notifikasi (TC-05) | ✅ | `5b32380` | Approved (0/0/4 Minor) |
| 10 | Verifikasi admin setujui/tolak, file bukti ber-policy, UAT (TC-07) | ✅ | `b9b3afa` | Approved (0/0/7 Minor) |
| 11 | Adapter Midtrans fake + webhook signature idempoten | ✅ | `08be9dc`, `efcbc5a` + fix `6569422` | Needs fixes → **Approved** |
| 12 | Seeder demo 3 lapangan + perbarui PROGRESS/README | ✅ | `78ba10a` | DemoSeederTest 1/1, suite 95 passed |
| — | Final whole-branch review (`0c90c1a..HEAD`) | ⏳ **NEXT** | — | — |

Detail ruling/deviasi/Minor-ditunda per task: `.superpowers/sdd/2026-10-18-plan-b-booking-domain/progress.md`. Catatan kerja tersisa yang belum ter-commit: file plan Plan B masih **untracked**, dan `docs/PRD.md`/`docs/SRS.md`/`package-lock.json` berisi edit lokal user yang sengaja dibiarkan di luar commit plan (ruling controller).

**Isi Plan B yang sudah jadi:** pricing (kalkulator + validator celah/tumpang tindih), slot grid publik ber-4 status dengan cek lazy kedaluwarsa, mesin status tunggal `BookingStateMachine`, booking atomik anti-double-booking (`SELECT … FOR UPDATE` per lapangan, TC-01/02/03), kedaluwarsa otomatis `bookings:expire` tiap menit (TC-04), UI publik (beranda/daftar/detail lapangan/jadwal), alur booking 4 langkah + unggah bukti transfer (TC-05), riwayat & notifikasi in-app, verifikasi pembayaran admin setujui/tolak + route file bukti ber-policy (TC-07), adapter Midtrans fake + webhook SHA-512 idempoten, navigasi role-aware, seeder demo 3 lapangan.

**Plan C akan menambah (Admin & Pembayaran lanjutan):** CRUD admin lapangan/jam operasional/tarif/blokir slot, booking manual walk-in, aksi admin tandai selesai / batalkan, pembatalan & reschedule pelanggan (F-21/22), e-ticket cetak, dashboard/laporan/ekspor (CSV + dompdf), kelola pelanggan, upload foto lapangan, promo (F-15), ulasan (F-16), booking berulang (F-17), pengingat H-5 menit.

---

## 1. Posisi dalam alur kerja

Jalur: **Arsitektural** (proyek baru) → klaifikasi ✓ → pertanyaan klarifikasi ✓ (8/8) → pendekatan arsitektur ✓ → **desain per bagian (DI SINI)** → tulis spec → review spec user → `writing-plans` → implementasi.

| # | Langkah | Status |
|---|---|---|
| 1 | Baca PRD + SRS seluruhnya | ✅ selesai (PRD 8 hal, SRS 13 hal, 0 selisih kata) |
| 2 | Klarifikasi kebutuhan (8 pertanyaan) | ✅ selesai — jawaban di §3 |
| 3 | Pilih pendekatan arsitektur | ✅ **Pendekatan 1** (monolith, slot dihitung dinamis) |
| 4 | Desain Bagian 1 — stack/infrastruktur | ✅ **disetujui user** |
| 5 | Desain Bagian 2 — model data & integritas | ✅ **disetujui user** |
| 6 | Desain Bagian 3 — alur booking, pembayaran, otorisasi | ✅ **disetujui user** |
| 7 | Desain Bagian 4 — notifikasi, fitur Could, pengujian | ✅ **disetujui user** |
| 8 | Tulis spec → `docs/superpowers/specs/2026-10-17-futsalbook-design.md` + commit | ✅ selesai (commit `62b0892`, git sudah init) |
| 9 | Spec self-review + review user | ✅ self-review selesai; **spec di-approve user** ("ya lanjut review dan mulai eksekusi") |
| 10 | Rencana implementasi | ✅ **Plan A** ditulis + self-review (`docs/superpowers/plans/2026-10-17-plan-a-foundation.md`); Plan B–D menyusul berurutan setiap plan selesai |
| 11 | Pilih metode eksekusi (subagent-driven / native) | ✅ selesai — **subagent-driven** |
| 12 | Eksekusi Plan A (Task 1–6) | ✅ **selesai** — commit `ac96fcd`, suite 41/41 |
| 13 | Tulis Plan B–D + eksekusi | ✅ **Plan B: Task 1–12 selesai, lolos review per task** (final review berjalan); Plan C/D menunggu |
| 14 | Implementasi (TDD, commit per tahap) | 🔄 berjalan bersama 12–13 — Plan A selesai (`ac96fcd`), Plan B selesai (final review berikutnya), Plan C/D menyusul |

---

## 2. Keputusan yang SUDAH DIKUNCI (tidak usah ditanya lagi)

| Aspek | Keputusan |
|---|---|
| Nama sistem | **FutsalBook** |
| Backend | **Laravel** (versi stabil terbaru saat scaffold) + Blade + **Breeze** + Tailwind |
| Database | **MySQL 8** (via Docker) |
| Antarmuka | Blade biasa untuk admin juga (tanpa Filament); RBAC middleware sendiri |
| Peran | `pelanggan`, `admin` saja — **Pemilik digabung Admin** |
| Lingkup fitur | **F-01 … F-17 semua**, termasuk F-15 promo, F-16 ulasan, F-17 booking berulang |
| Pembayaran | transfer manual + verifikasi admin **DAN Midtrans** (integrasi = deviasi dari PRD v1.0 yang dicatat sebagai perubahan lingkup) |
| Midtrans | **adapter** `PaymentGatewayInterface` → `MidtransGateway` + `FakeMidtransGateway` (deviasi: implementasi dengan fake dulu, keys menyusul) |
| Pengujian | **TDD penuh Pest**: unit + feature + skenario TC-01…TC-07 SRS |
| Email | in-app + email; dev ditangkap **Mailpit**; SMTP asli via `.env` |
| Deploy/jalankan | **Docker di mesin ini**; implementasi aktual disederhanakan user: compose **6 service** `app` (`php artisan serve`:8000), `node`, `db` (3307), `scheduler`, `queue`, `mailpit` — tanpa nginx/php-fpm (lihat `docker-compose.yml`) |
| Git | init dari awal, **commit bertahap konvensional** |
| F-15/16/17 | versi minimal (YAGNI): promo kode persen/nominal khusus transfer manual; ulasan 1× per booking Selesai; booking berulang = N booking mingguan dibuat **atomik** dalam satu transaksi |
| Bahasa/zona | UI & pesan **Bahasa Indonesia**, zona `Asia/Jakarta`, rupiah `Rp 75.000` |

---

## 3. Jawaban klarifikasi (riwayat)

1. Jalankan di mana → **A. Docker** (MySQL belum terpasang di mesin ini; PHP 8.2/8.3, Composer, Node, Docker tersedia)
2. Pengujian → **A. TDD penuh Pest** (unit, feature, TC-01…07)
3. Scaffolding → **A. Breeze Blade + Tailwind**
4. Admin → **A. Blade biasa + RBAC sendiri**
5. Midtrans → **B. adapter + fake dulu, keys menyusul**
6. F-15/16/17 → **A. versi minimal yang benar (YAGNI)**
7. Git → **A. init + commit bertahap**
8. Notifikasi → **A. in-app + email via Mailpit**

---

## 4. Desain — ringkasan yang sudah direview user

**Bagian 1 (✅ disetujui):** Laravel terbaru + Breeze/Blade/Tailwind; MySQL 8; queue driver database; Midtrans via adapter; Mailpit; Compose 5 service (`nginx`, `app` php:8.3-fpm, `scheduler`, `queue`, `db`) — *implementasi aktual: disederhanakan user jadi 6 service tanpa nginx, `app` = `php artisan serve`:8000, MySQL host 3307, Mailpit ditambah; tercatat di ledger Plan B*; Pint + Larastan + Pest (`composer lint`, `composer test`); file bukti bayar & foto privat di `storage/app/private` (JPG/PNG/PDF, maks 2 MB, `client_max_body_size 3m`); rahasia hanya di `.env`.

**Bagian 2 (✅ disetujui):** 9 tabel SRS dipertahankan persis + kolom tambahan ( Midtrans: `order_id/transaction_id/payment_type/paid_at/raw_response`; booking: `alasan`, `promo_id`, `diskon`, `sumber`; `users.role` 2 nilai). Tabel baru: `promos`, `reviews`. F-17 tanpa tabel sendiri (batch N booking atomik). Mesin status tunggal `BookingStateMachine`: Menunggu Pembayaran → Menunggu Verifikasi → Dikonfirmasi → Selesai, cabang Ditolak/Dibatalkan/Kedaluwarsa. Anti-overlap: transaksi + `SELECT … FOR UPDATE` baris `fields` (kunci per lapangan), karena MySQL tak punya unique-index parsial — dibuktikan test TC-03. Aturan: tarif wajib menutupi jam operasional tanpa celah; 7 baris `operating_hours` (NULL = tutup); payment 1:N, status booking dari payment terakhir; booking Selesai tak bisa diubah; lapangan ber-riwayat hanya dinonaktifkan.

**Bagian 3 (✅ disetujui):** alur booking tepat 4 langkah (jadwal publik → pilih slot berurutan → konfirmasi atomik + `expired_at` +30 menit → bayar); booking maksimal H+30 (asumsi); kedaluwarsa 2 lapis (command `bookings:expire` tiap menit + cek lazy); verifikasi bayar manual admin (setuju/tolak+alasan, slot dilepas, log); Midtrans Snap dengan webhook idempoten + verifikasi signature (settlement→otomatis Dikonfirmasi, challenge→verifikasi manual, cancel/expire→aturan 30 menit); RBAC: tamu (beranda/lapangan/jadwal), login (booking/riwayat/profil), `role:admin` prefix `/admin/**` → TC-06; CSRF, rate-limit login, validasi upload.

**Bagian 4 (✅ disetujui):** notifikasi 2 kanal via queue database (in-app + email, termasuk pengingat H-5 menit); e-ticket print-CSS tanpa QR; dashboard/laporan/ekspor **dompdf + CSV**; F-15 promo (kuota direserve + dikembalikan, kunci ke transfer manual), F-16 ulasan 1× per booking Selesai, F-17 batch 2–12 minggu atomik & bayar per booking; strategi Pest 5 lapis (unit/feature/konkurensi/gateway/UAT) + seeder demo 3 lapangan.

**Status:** seluruh desain disetujui → **spec ditulis & di-commit** (`62b0892`). Menunggu review user atas spec, lalu `writing-plans`.

---

## 5. Cara melanjutkan setelah token habis

1. Baca file ini, lalu **ledger Plan B** `.superpowers/sdd/2026-10-18-plan-b-booking-domain/progress.md` (status per task, ruling, Minor yang ditunda, temuan review terbuka), lalu `docs/PRD.md` & `docs/SRS.md` (acuan teknis = SRS, tujuan/prioritas = PRD).
2. Cari `⏳`/`NEXT` di atas → itu titik lanjut saat ini: **eksekusi Task 12** dari `docs/superpowers/plans/2026-10-18-plan-b-booking-domain.md` dengan metode subagent-driven yang sama (task-brief → implementer → review → perbaikan bila Needs fixes → ledger), lalu **final whole-branch review**, lalu Plan C/D.
3. Kondisi repo saat berhenti: branch **`feat/plan-b-booking-domain`** (16 commit di atas `0c90c1a`), suite 93 passed + 1 skip. Verifikasi dulu saat resume: `docker compose up -d --build` lalu `docker compose exec app composer test`. Brief task Plan B yang sudah dibuat ada di `.superpowers/sdd/2026-10-18-plan-b-booking-domain/task-12-brief.md` **belum dibuat** — buat via `task-brief` script saat mulai Task 12.
4. **Perbarui file ini setiap kali satu langkah selesai** (aturan user).
