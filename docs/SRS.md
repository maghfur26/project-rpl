<!-- Page 1 -->

# SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
Software Requirements Specification (SRS)
Pengembangan Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
untuk Efisiensi Pengelolaan Jadwal
Mata Kuliah: Rekayasa Perangkat Lunak | Versi 1.0 | Oktober 2026 | Mengacu pada format
IEEE 830 / ISO/IEC/IEEE 29148

> **Status implementasi (diperbarui 6 November 2026).** Dokumen ini diturunkan dari PDF SRS asli dan
> disesuaikan dengan kondisi kode saat ini. **Aplikasi tidak menggunakan payment gateway**;
> pembayaran dilakukan secara manual dengan konfirmasi admin melalui WhatsApp, lalu admin
> memverifikasi status pembayaran. Setiap tabel kebutuhan tetap punya kolom **Status**.

**Ringkasan status kebutuhan**

| Area (kebutuhan) | Status | Catatan |
|---|---|---|
| Autentikasi & akun (SRS-F-01…07) | ✅ Diimplementasi | `test_new_users_can_register`, `requires_valid_indonesian_phone_on_registration`, `blocks_pelanggan_from_admin_pages` (TC-06), `test_account_with_booking_history_cannot_be_deleted` |
| Manajemen lapangan & tarif (SRS-F-08…11) | 🟡 Sebagian | CRUD lapangan, jam operasional, blokir slot, dan harga per jam; tarif per hari/prime time belum |
| Jadwal & booking (SRS-F-12…22) | 🟡 Sebagian | jadwal, booking, anti double booking, kedaluwarsa, dan riwayat berjalan; pembatalan/reschedule & walk-in belum |
| Pembayaran (SRS-F-23…27) | ✅ Diimplementasi | manual via WhatsApp + verifikasi admin; tanpa payment gateway |
| Notifikasi (SRS-F-28…29) | ✅ Diimplementasi | notifikasi in-app; e-ticket cetak belum |
| Dashboard & laporan (SRS-F-30…34) | 🟡 Sebagian | dashboard statistik; laporan periodik/ekspor & kelola pelanggan belum |
| Skema database (§6) | ✅ Diimplementasi | seluruh tabel/enum/FK |
| Antarmuka & pesan Indonesia (§4.1) | ✅ Diimplementasi | `APP_LOCALE=id`, `lang/id/*` |
| Pengujian (§8, TC-01…TC-07) | ✅ Diimplementasi | Pest/Pint/Larastan; >100 test berjalan |

1. Pendahuluan
1.1 Tujuan Dokumen
Dokumen ini menjelaskan kebutuhan perangkat lunak Sistem Informasi Booking Lapangan
Futsal secara lengkap, meliputi kebutuhan fungsional, non-fungsional, antarmuka, dan
model data. Dokumen ditujukan bagi pengembang, penguji, dosen pembimbing, dan
pengelola lapangan sebagai acuan pengembangan dan pengujian.
1.2 Lingkup Produk
Sistem berbasis web bernama FutsalBook (nama sementara) yang memungkinkan
pelanggan memesan lapangan futsal secara online serta membantu admin mengelola
lapangan, jadwal, pembayaran, dan laporan secara terintegrasi. Sistem bertujuan
menghilangkan jadwal bentrok dan meningkatkan efisiensi pengelolaan jadwal.
1.3 Definisi, Akronim, dan Singkatan

| Istilah | Penjelasan |
|---|---|
| SRS | Software Requirements Specification |
| PRD | Product Requirements Document |
| Slot | Satuan waktu sewa lapangan (1 jam) |
| Double booking | Dua pemesanan aktif pada slot dan lapangan yang<br>sama |
| Walk-in | Pelanggan yang memesan langsung di lokasi |
| CRUD | Create, Read, Update, Delete |
| UI | User Interface |

Page 1 of 13

<!-- Page 2 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
1.4 Referensi
IEEE Std 830-1998, Recommended Practice for Software Requirements Specifications.
ISO/IEC/IEEE 29148:2018, Requirements Engineering.
Dokumen PRD Sistem Informasi Booking Lapangan Futsal v1.0.
1.5 Gambaran Dokumen
Bab 2 menjelaskan gambaran umum sistem, Bab 3 kebutuhan fungsional, Bab 4 kebutuhan
antarmuka, Bab 5 kebutuhan non-fungsional, Bab 6 model data, dan Bab 7 matriks
keterlacakan.
2. Deskripsi Umum
2.1 Perspektif Produk
Sistem merupakan aplikasi web mandiri yang berjalan pada arsitektur client-server tiga
lapis: lapisan presentasi (browser), lapisan aplikasi (server web), dan lapisan data (basis
data relasional). Pengguna mengakses sistem melalui browser pada perangkat desktop
maupun mobile.
2.2 Fungsi Utama Produk
Autentikasi dan manajemen akun.
Manajemen lapangan, jam operasional, dan tarif.
Pengecekan ketersediaan jadwal dan pemesanan.
Pembayaran dan verifikasi.
Pembatalan dan penjadwalan ulang.
Notifikasi status.
Dashboard dan laporan.
Page 2 of 13

<!-- Page 3 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
2.3 Karakteristik Pengguna

| Pengguna | Hak Akses | Keahlian |
|---|---|---|
| Pelanggan | Melihat jadwal, booking, konfirmasi bayar,<br>riwayat | Dasar (pengguna internet<br>umum) |
| Admin | Pengelolaan data lapangan & jadwal, booking,<br>verifikasi pembayaran | Menengah |
| Pemilik | Tidak ada sebagai peran terpisah — digabung dengan<br>Admin (`users.role` hanya `pelanggan`/`admin`) | Dasar |

**Status:** Diimplementasi — enum `App\Enums\Role`
(`Pelanggan`, `Admin`) pada migrasi `2026_10_17_000004`; terverifikasi test:
`registers_pelanggan_with_default_role` dan `AdminSeederTest`.

2.4 Batasan
Aplikasi berbasis web dan memerlukan koneksi internet.
Pembayaran versi 1.0 dilakukan secara manual dengan konfirmasi admin melalui
WhatsApp; tidak menggunakan payment gateway.
Zona waktu operasional mengikuti zona waktu lokasi lapangan (WIB).
Registrasi tanpa verifikasi email — akun langsung aktif (keputusan desain).
Kata sandi tersimpan pada kolom fisik `password_hash` (alias tulis `password`,
bidang formulir tetap `password`).
2.5 Asumsi dan Ketergantungan
Pengguna memiliki browser modern dan koneksi internet.
Layanan email (SMTP) tersedia untuk notifikasi; untuk development email ditangkap
Mailpit (`localhost:8025`), SMTP asli diatur lewat `.env`.
Server hosting mendukung HTTPS (penyediaan hosting/HTTPS menyusul).

**Status:** Diimplementasi — batasan tanpa verifikasi email, kolom `password_hash`, dan
pembayaran manual via WhatsApp tanpa payment gateway. Penyediaan HTTPS production
menyusul.
3. Kebutuhan Fungsional
Setiap kebutuhan diberi kode SRS-F-xx dan prioritas (W = Wajib, P = Penting, O =
Opsional).
3.1 Modul Autentikasi dan Akun

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-01 | Sistem harus menyediakan registrasi pelanggan<br>dengan data nama, email, nomor HP, dan kata sandi | W | ✅ Diimplementasi — test<br>`test_new_users_can_register`,<br>`registers_pelanggan_with_default_role` |
| SRS-F-02 | Sistem harus memvalidasi email unik dan format<br>nomor HP | W | ✅ Diimplementasi — regex<br>`^(08\|628)[0-9]{7,12}$`; test<br>`requires_valid_indonesian_phone_on_registration` |
| SRS-F-03 | Sistem harus menyediakan login dan logout untuk<br>pelanggan dan admin | W | ✅ Diimplementasi — test<br>`test_users_can_authenticate_using_the_login_screen`,<br>`test_users_can_logout` |

Page 3 of 13

<!-- Page 4 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-04 | Sistem harus menyimpan kata sandi dalam bentuk<br>hash | W | ✅ Diimplementasi — kolom fisik<br>`password_hash` (migrasi `2026_10_17_000013`),<br>`User::getAuthPasswordName()` |
| SRS-F-05 | Sistem harus menyediakan fitur ubah profil dan<br>ubah kata sandi | P | ✅ Diimplementasi — test<br>`test_profile_information_can_be_updated`,<br>`test_password_can_be_updated`, plus hapus akun terjaga<br>riwayat: `test_account_with_booking_history_cannot_be_deleted` |
| SRS-F-06 | Sistem harus menyediakan fitur lupa kata sandi<br>melalui email | O | ✅ Diimplementasi — test<br>`test_reset_password_link_can_be_requested`,<br>`test_password_can_be_reset_with_valid_token` (dev via Mailpit) |
| SRS-F-07 | Sistem harus membatasi akses halaman<br>berdasarkan peran (RBAC) | W | ✅ Diimplementasi — middleware `role`<br>→ 403 "Akses ditolak."; test<br>`blocks_pelanggan_from_admin_pages` (TC-06) |

**Status:** Diimplementasi — seluruh SRS-F-01 s.d. SRS-F-07
sudah berjalan. Catatan desain yang berlaku: registrasi **tanpa verifikasi email**;
peran hanya `pelanggan`/`admin` (tanpa `pemilik`); nomor HP regex
`^(08|628)[0-9]{7,12}$`.

3.2 Modul Manajemen Lapangan dan Tarif (Admin)

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-08 | Admin dapat menambah, melihat, mengubah, dan<br>menonaktifkan data lapangan (nama, jenis lantai,<br>deskripsi, foto, status) | W | ✅ Diimplementasi — CRUD admin + unggah foto |
| SRS-F-09 | Admin dapat mengatur jam operasional per hari | W | ✅ Diimplementasi — form jam operasional 7 hari |
| SRS-F-10 | Admin dapat mengatur tarif per jam, termasuk tarif<br>berbeda untuk hari kerja, akhir pekan, dan prime<br>time | W | 🟡 Sebagian — harga per jam (flat); tarif per<br>hari/prime time belum |
| SRS-F-11 | Admin dapat memblokir slot tertentu (perawatan,<br>acara khusus) beserta alasan | P | ✅ Diimplementasi — form blokir slot + alasan |

**Status:** Sebagian — SRS-F-08, F-09, dan F-11 sudah diimplementasi; F-10 baru
mendukung satu harga per jam untuk semua hari.

3.3 Modul Jadwal dan Booking

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-12 | Sistem harus menampilkan ketersediaan slot per<br>lapangan per tanggal dengan status Tersedia,<br>Ditahan, Terpesan, atau Diblokir | W | ✅ Diimplementasi — halaman jadwal publik |
| SRS-F-13 | Pelanggan dapat memilih satu atau lebih slot<br>berurutan pada satu lapangan dan tanggal | W | ✅ Diimplementasi — pilih rentang jam berurutan |
| SRS-F-14 | Sistem harus menghitung total biaya berdasarkan<br>tarif yang berlaku | W | ✅ Diimplementasi — `PricingCalculator` |

Page 4 of 13

<!-- Page 5 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-15 | Sistem harus mencegah double booking dengan<br>validasi ketersediaan pada saat konfirmasi<br>(transaksi atomik) | W | ✅ Diimplementasi — uji concurrency (TC-02, TC-03) |
| SRS-F-16 | Sistem harus menolak pemesanan untuk waktu<br>yang sudah lewat | W | ✅ Diimplementasi — validasi tanggal & slot lampau |
| SRS-F-17 | Sistem harus membuat kode booking unik dan<br>menahan slot selama batas waktu pembayaran<br>(default 30 menit) | W | ✅ Diimplementasi — kode `FB-YYMMDD-XXXX` + `expired_at` |
| SRS-F-18 | Sistem harus mengubah status booking menjadi<br>Kedaluwarsa dan membuka slot kembali jika<br>pembayaran tidak dikonfirmasi sebelum batas waktu | W | ✅ Diimplementasi — `ExpiryTest` |
| SRS-F-19 | Admin dapat menginput booking manual untuk<br>pelanggan walk-in atau via telepon | W | ⬜ Belum — kolom `sumber` sudah ada |
| SRS-F-20 | Pelanggan dapat melihat daftar dan detail riwayat<br>booking beserta statusnya | W | ✅ Diimplementasi — daftar & detail riwayat |
| SRS-F-21 | Pelanggan dapat membatalkan booking paling<br>lambat H-1 | P | ⬜ Belum |
| SRS-F-22 | Pelanggan dapat mengajukan reschedule ke slot<br>kosong paling lambat H-1 | P | ⬜ Belum |

**Status:** Sebagian — SRS-F-12…F-18 dan F-20 sudah diimplementasi (jadwal, booking,
anti double booking, kedaluwarsa, riwayat). F-19 (walk-in), F-21 (pembatalan), dan
F-22 (reschedule) belum diimplementasi.

Page 5 of 13

<!-- Page 6 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
3.4 Modul Pembayaran

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-23 | Sistem harus menampilkan ringkasan tagihan dan<br>tombol konfirmasi pembayaran ke admin melalui<br>WhatsApp | W | ✅ Diimplementasi |
| SRS-F-24 | Pelanggan dapat mengonfirmasi pembayaran ke<br>admin melalui WhatsApp dengan detail booking<br>terisi otomatis | W | ✅ Diimplementasi |
| SRS-F-25 | Admin dapat melihat detail pembayaran lalu<br>menyetujui atau menolak disertai alasan | W | ✅ Diimplementasi — `AdminVerificationTest` |
| SRS-F-26 | Sistem harus memperbarui status booking<br>otomatis sesuai hasil verifikasi | W | ✅ Diimplementasi |
| SRS-F-27 | Sistem harus mencatat status pembayaran: Belum<br>Dibayar, Menunggu Verifikasi, Lunas, Ditolak,<br>Dikembalikan | W | ✅ Diimplementasi — enum<br>`PaymentStatus` (5 nilai) |

**Status:** Diimplementasi — alur pembayaran manual: pelanggan menghubungi admin via
WhatsApp, admin menyetujui atau menolak, status booking dan pembayaran diperbarui, lalu
notifikasi dikirim. Tidak ada integrasi payment gateway.

3.5 Modul Notifikasi

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-28 | Sistem harus mengirim notifikasi (email dan/atau<br>dalam aplikasi) saat booking dibuat, dikonfirmasi,<br>ditolak, dibatalkan, atau akan kedaluwarsa | P | ✅ Diimplementasi — notifikasi in-app |
| SRS-F-29 | Sistem harus menyediakan bukti booking (e-ticket)<br>yang dapat dilihat dan dicetak | P | ⬜ Belum (keputusan: tanpa QR, cetak via CSS) |

**Status:** Sebagian — notifikasi in-app sudah berjalan; e-ticket yang dapat dicetak
belum diimplementasi.

3.6 Modul Dashboard dan Laporan

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-30 | Admin dapat melihat dashboard berisi jumlah<br>booking hari ini, booking menunggu verifikasi,<br>pendapatan, dan okupansi lapangan | P | ✅ Diimplementasi — kartu statistik dashboard |
| SRS-F-31 | Admin dapat melihat jadwal harian dan mingguan<br>dalam bentuk kalender atau tabel | W | 🟡 Sebagian — daftar booking admin; kalender belum |
| SRS-F-32 | Admin dapat membuat laporan booking dan<br>pendapatan per periode (harian, bulanan, rentang<br>tanggal) | P | ⬜ Belum |

Page 6 of 13

<!-- Page 7 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Kebutuhan | Prioritas | Status |
|---|---|---|---|
| SRS-F-33 | Admin dapat mengekspor laporan ke PDF atau<br>Excel | O | ⬜ Belum |
| SRS-F-34 | Admin dapat mengelola data pelanggan (lihat, cari,<br>nonaktifkan) | P | ⬜ Belum |

**Status:** Sebagian — dashboard statistik dan daftar booking admin sudah ada; laporan
periodik, ekspor, dan kelola pelanggan belum diimplementasi.

3.7 Use Case

| Aktor | Use Case |
|---|---|
| Pelanggan | UC-01 Registrasi; UC-02 Login; UC-03 Lihat jadwal;<br>UC-04 Booking lapangan; UC-05 Konfirmasi<br>pembayaran via WhatsApp; UC-06 Lihat riwayat; UC-07 Batalkan<br>booking; UC-08 Reschedule |
| Admin | UC-09 Kelola lapangan; UC-10 Kelola tarif dan<br>jadwal; UC-11 Blokir slot; UC-12 Verifikasi<br>pembayaran; UC-13 Input booking manual; UC-14<br>Kelola booking; UC-15 Lihat laporan; UC-16 Kelola<br>pelanggan |
| Sistem | UC-17 Kedaluwarsakan booking otomatis; UC-18<br>Kirim notifikasi |

3.8 Spesifikasi Use Case Utama: UC-04 Booking Lapangan

| Elemen | Uraian |
|---|---|
| Aktor | Pelanggan |
| Prakondisi | Pelanggan sudah login |
| Pemicu | Pelanggan memilih menu Booking |
| Alur utama | 1. Pelanggan memilih tanggal. 2. Sistem<br>menampilkan slot per lapangan. 3. Pelanggan<br>memilih lapangan dan slot. 4. Sistem menampilkan<br>ringkasan dan total biaya. 5. Pelanggan<br>mengonfirmasi. 6. Sistem memvalidasi<br>ketersediaan dan menyimpan booking berstatus<br>Menunggu Pembayaran. 7. Sistem menampilkan<br>kode booking dan instruksi pembayaran. |

Page 7 of 13

<!-- Page 8 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| Elemen | Uraian |
|---|---|
| Alur alternatif | 6a. Slot sudah diambil pengguna lain: sistem<br>menampilkan pesan dan meminta memilih slot lain.<br>6b. Waktu sudah lewat: sistem menolak pilihan. |
| Pascakondisi | Booking tersimpan, slot ditahan selama 30 menit |

3.9 Spesifikasi Use Case Utama: UC-12 Verifikasi Pembayaran

| Elemen | Uraian |
|---|---|
| Aktor | Admin |
| Prakondisi | Admin sudah login; terdapat booking berstatus<br>Menunggu Verifikasi |
| Alur utama | 1. Admin membuka daftar pembayaran. 2. Admin<br>memilih booking dan melihat detail pembayaran. 3.<br>Admin menyetujui. 4. Sistem mengubah status<br>booking menjadi Dikonfirmasi dan pembayaran<br>Lunas. 5. Sistem mengirim notifikasi ke pelanggan. |
| Alur alternatif | 3a. Admin menolak dengan alasan: status Ditolak,<br>slot dilepas, pelanggan diberi notifikasi. |
| Pascakondisi | Status booking dan pembayaran diperbarui |

4. Kebutuhan Antarmuka Eksternal
4.1 Antarmuka Pengguna
Desain responsif untuk layar desktop, tablet, dan ponsel.
Navigasi konsisten; alur booking maksimal 4 langkah.
Pesan kesalahan dan validasi ditampilkan jelas dalam Bahasa Indonesia.
Halaman utama: Beranda, Daftar Lapangan, Jadwal, Booking, Pembayaran, Riwayat,
Notifikasi, Profil (pelanggan); Dashboard, Booking, Pembayaran, Lapangan, Jadwal (admin).
4.2 Antarmuka Perangkat Keras
Tidak ada perangkat keras khusus; sistem diakses melalui perangkat dengan browser.
Page 8 of 13

<!-- Page 9 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
4.3 Antarmuka Perangkat Lunak

| Komponen | Keterangan |
|---|---|
| Basis data | MySQL atau PostgreSQL |
| Server web | Apache atau Nginx |
| Bahasa/Framework | Laravel (PHP) atau Node.js (Express); frontend<br>HTML, CSS, JavaScript |
| Layanan email | SMTP |

4.4 Antarmuka Komunikasi
Komunikasi menggunakan protokol HTTPS; pertukaran data antara klien dan server
melalui HTTP request (form atau JSON).
5. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| SRS-NF-01 | Kinerja | Halaman dimuat < 3 detik pada koneksi normal;<br>pengecekan ketersediaan < 2 detik |
| SRS-NF-02 | Kinerja | Mendukung minimal 100 pengguna aktif bersamaan |
| SRS-NF-03 | Keamanan | Kata sandi di-hash (misalnya bcrypt); seluruh<br>komunikasi melalui HTTPS |
| SRS-NF-04 | Keamanan | Proteksi terhadap SQL Injection, XSS, dan CSRF |
| SRS-NF-05 | Keamanan | Kontrol akses berbasis peran; sesi berakhir<br>otomatis setelah tidak aktif |
| SRS-NF-06 | Keamanan | Validasi dan sanitasi seluruh input pengguna |
| SRS-NF-07 | Keandalan | Ketersediaan sistem ≥ 99%; backup basis data<br>berkala (minimal mingguan) |
| SRS-NF-08 | Integritas data | Transaksi basis data untuk menjamin tidak ada<br>double booking |
| SRS-NF-09 | Usability | Pengguna baru dapat menyelesaikan booking<br>tanpa panduan dalam < 5 menit |

Page 9 of 13

<!-- Page 10 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Kategori | Kebutuhan |
|---|---|---|
| SRS-NF-10 | Kompatibilitas | Mendukung Chrome, Firefox, Edge, dan Safari versi<br>terbaru |
| SRS-NF-11 | Maintainability | Kode terstruktur (pola MVC) dan terdokumentasi |
| SRS-NF-12 | Portabilitas | Dapat dipindahkan ke lingkungan hosting lain<br>tanpa perubahan besar |
| SRS-NF-13 | Audit | Aktivitas penting (verifikasi bayar, ubah tarif,<br>batalkan booking) dicatat dalam log |

6. Model Data
6.1 Entitas dan Atribut Utama

| Entitas | Atribut |
|---|---|
| users | id, nama, email, no_hp, password_hash, role<br>(pelanggan/admin), status, created_at |
| fields (lapangan) | id, nama, jenis_lantai, deskripsi, foto, status |
| operating_hours | id, field_id, hari, jam_buka, jam_tutup |
| pricing | id, field_id, tipe_hari (kerja/akhir pekan), jam_mulai,<br>jam_selesai, harga_per_jam |
| bookings | id, kode_booking, user_id, field_id, tanggal,<br>jam_mulai, jam_selesai, total_harga, status,<br>expired_at, created_by (pelanggan/admin),<br>created_at |
| payments | id, booking_id, metode, jumlah, bukti_path, status,<br>verified_by, verified_at, catatan |
| blocked_slots | id, field_id, tanggal, jam_mulai, jam_selesai, alasan,<br>created_by |
| notifications | id, user_id, judul, pesan, dibaca, created_at |
| activity_logs | id, user_id, aksi, detail, created_at |

6.2 Relasi Antar Entitas
users 1 : N bookings
Page 10 of 13

<!-- Page 11 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
fields 1 : N bookings
fields 1 : N operating_hours dan pricing
fields 1 : N blocked_slots
bookings 1 : N payments
users 1 : N notifications dan activity_logs
6.3 Aturan Integritas
Kombinasi (field_id, tanggal, rentang jam) pada booking aktif tidak boleh tumpang
tindih.
Booking yang sudah Selesai tidak dapat diubah atau dihapus.
Penghapusan lapangan hanya berupa penonaktifan jika telah memiliki riwayat booking.
7. Status dan Aturan Bisnis
7.1 Status Booking
Menunggu Pembayaran → Menunggu Verifikasi → Dikonfirmasi → Selesai. Status cabang:
Ditolak, Dibatalkan, Kedaluwarsa.
7.2 Aturan Bisnis
Durasi sewa minimum 1 jam dengan kelipatan 1 jam.
Booking tanpa pembayaran kedaluwarsa setelah 30 menit.
Pembatalan dan reschedule paling lambat H-1; kebijakan pengembalian dana
ditetapkan admin.
Hanya admin yang dapat memblokir slot dan menginput booking manual.
Booking tidak dapat dibuat untuk waktu yang sudah lewat.
8. Rencana Pengujian Ringkas

| Jenis | Cakupan |
|---|---|
| Unit testing | Validasi form, perhitungan harga, aturan slot |
| Integration testing | Alur booking, pembayaran, dan status |
| Concurrency testing | Dua pengguna memesan slot yang sama secara<br>bersamaan |
| Security testing | Akses lintas peran, injeksi, XSS, CSRF |

Page 11 of 13

<!-- Page 12 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| Jenis | Cakupan |
|---|---|
| User acceptance testing | Skenario pelanggan dan admin berdasarkan use<br>case |

Contoh Skenario Uji

| ID | Skenario | Hasil yang Diharapkan |
|---|---|---|
| TC-01 | Booking slot kosong | Booking berhasil, status Menunggu<br>Pembayaran |
| TC-02 | Booking slot yang sudah terpesan | Ditolak dengan pesan slot tidak tersedia |
| TC-03 | Dua pengguna memesan slot sama<br>bersamaan | Hanya satu yang berhasil |
| TC-04 | Tidak bayar dalam 30 menit | Status Kedaluwarsa, slot terbuka |
| TC-05 | Pelanggan mengonfirmasi pembayaran via WhatsApp | Pesan berisi detail booking terisi otomatis dan admin dapat memverifikasi |
| TC-06 | Pelanggan membuka halaman admin | Akses ditolak |
| TC-07 | Admin menyetujui pembayaran | Status Dikonfirmasi dan notifikasi<br>terkirim |

9. Matriks Keterlacakan (PRD ke SRS)

| Fitur PRD | Kebutuhan SRS |
|---|---|
| F-01 Registrasi dan login | SRS-F-01 s.d. SRS-F-07 |
| F-02 Manajemen lapangan | SRS-F-08, SRS-F-09 |
| F-03 Jadwal dan tarif | SRS-F-09, SRS-F-10, SRS-F-11 |
| F-04 Cek ketersediaan | SRS-F-12 |
| F-05 Booking | SRS-F-13, SRS-F-14, SRS-F-17 |
| F-06 Pencegahan double booking | SRS-F-15, SRS-F-16, SRS-NF-08 |

Page 12 of 13

<!-- Page 13 -->

SRS - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| Fitur PRD | Kebutuhan SRS |
|---|---|
| F-07 Pembayaran | SRS-F-23 s.d. SRS-F-27 |
| F-08 Manajemen booking admin | SRS-F-19, SRS-F-25, SRS-F-31 |
| F-09 Riwayat booking | SRS-F-20 |
| F-10 Pembatalan | SRS-F-21 |
| F-11 Reschedule | SRS-F-22 |
| F-12 Notifikasi | SRS-F-28 |
| F-13 Dashboard dan laporan | SRS-F-30, SRS-F-32, SRS-F-33 |
| F-14 E-ticket | SRS-F-29 |

Page 13 of 13
