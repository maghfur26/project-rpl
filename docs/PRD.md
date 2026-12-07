<!-- Page 1 -->

# PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
Product Requirements Document (PRD)
Pengembangan Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
untuk Efisiensi Pengelolaan Jadwal
Mata Kuliah: Rekayasa Perangkat Lunak | Versi 1.0 | Oktober 2026

> **Status implementasi (diperbarui 6 November 2026).** Dokumen ini diturunkan dari PDF PRD asli dan
> disesuaikan dengan kondisi kode saat ini. **Aplikasi tidak menggunakan payment gateway**;
> pembayaran dilakukan secara manual dengan konfirmasi admin melalui WhatsApp, lalu admin
> memverifikasi status pembayaran. Setiap bagian di bawah tetap mencantumkan baris **Status**.

**Ringkasan status fitur**

| Fitur / Area | Status | Catatan |
|---|---|---|
| F-01 Registrasi, login, logout | ✅ Diimplementasi | `test_new_users_can_register`, `test_users_can_logout` |
| Validasi nomor HP `^(08\|628)[0-9]{7,12}$` | ✅ Diimplementasi | `requires_valid_indonesian_phone_on_registration` |
| Blokir login akun nonaktif | ✅ Diimplementasi | `blocks_inactive_user_from_login` |
| RBAC / blokir area admin | ✅ Diimplementasi | `blocks_pelanggan_from_admin_pages` (TC-06) |
| Dashboard admin + seeder admin | ✅ Diimplementasi | `allows_admin_into_admin_dashboard`, `AdminSeederTest` |
| Profil (ubah data, ubah password, hapus akun terjaga riwayat) | ✅ Diimplementasi | `ProfileTest`, `PasswordUpdateTest` |
| Skema database seluruh tabel | ✅ Diimplementasi | 14 migrasi `2026_10_17_000001`–`000014` |
| Pesan validasi & autentikasi Bahasa Indonesia | ✅ Diimplementasi | `APP_LOCALE=id`, `lang/id/*` |
| F-02…F-04 lapangan, jadwal/tarif, cek ketersediaan | ✅ Diimplementasi | CRUD lapangan, jam operasional & harga, jadwal publik |
| F-05…F-06 booking & pencegahan double booking | ✅ Diimplementasi | uji TC-01…TC-04 + concurrency |
| F-07 pembayaran manual via WhatsApp + verifikasi admin | ✅ Diimplementasi | tanpa payment gateway — `AdminVerificationTest` |
| F-08 manajemen booking admin | 🟡 Sebagian | daftar booking + setujui/tolak pembayaran; input walk-in belum |
| F-09…F-11 riwayat, pembatalan, reschedule | 🟡 Sebagian | riwayat ✅; pembatalan & reschedule belum |
| F-12 notifikasi · F-13 dashboard/laporan · F-14 e-ticket | 🟡 Sebagian | notifikasi in-app & dashboard ✅; laporan periodik & e-ticket belum |
| F-15…F-17 promo, ulasan, booking berulang | ⬜ Belum diimplementasi | tabel `promos`/`reviews` sudah ada |
| Beranda publik, seeding demo, backup database | 🟡 Sebagian | beranda & seeder demo ✅; backup belum |

1. Ringkasan Produk
1.1 Latar Belakang
Pengelolaan penyewaan lapangan futsal di banyak tempat masih dilakukan secara manual,
misalnya lewat telepon, WhatsApp, atau buku catatan. Cara ini rawan menimbulkan jadwal
bentrok (double booking), kesalahan pencatatan pembayaran, pelanggan yang tidak bisa
melihat ketersediaan jadwal secara langsung, serta laporan pendapatan yang sulit
direkap.
1.2 Visi Produk
Menyediakan platform web terintegrasi yang memungkinkan pelanggan memesan
lapangan futsal secara mandiri, real-time, dan transparan, sekaligus membantu pengelola
mengatur jadwal, pembayaran, dan laporan dalam satu sistem.
1.3 Tujuan Produk
Menghilangkan jadwal bentrok melalui pengecekan ketersediaan otomatis.
Mempercepat proses pemesanan dari hitungan menit (manual) menjadi kurang dari 3
menit.
Mengurangi beban kerja admin dalam pencatatan booking dan pembayaran.
Menyediakan laporan pemesanan dan pendapatan yang akurat dan mudah diakses.
Meningkatkan kepuasan pelanggan lewat informasi jadwal dan harga yang transparan.
1.4 Sasaran Keberhasilan (Success Metrics)

| Metrik | Target |
|---|---|
| Kasus double booking | 0 kasus per bulan |
| Waktu proses pemesanan oleh pelanggan | < 3 menit |
| Waktu verifikasi pembayaran oleh admin | < 1 jam pada jam operasional |

Page 1 of 8

<!-- Page 2 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| Metrik | Target |
|---|---|
| Pemesanan yang dilakukan lewat sistem | > 80% dari total pemesanan |
| Waktu muat halaman utama | < 3 detik |
| Ketersediaan sistem | ≥ 99% |

2. Pengguna dan Persona
2.1 Peran Pengguna

| Peran | Deskripsi |
|---|---|
| Pelanggan (User) | Individu atau tim yang ingin menyewa lapangan |
| Admin | Pengelola yang mengatur lapangan, jadwal, harga,<br>booking, dan laporan |
| Pemilik (Owner) | Tidak ada sebagai peran terpisah — digabung dengan<br>Admin (keputusan desain; `users.role` hanya<br>`pelanggan` atau `admin`) |

**Status:** Diimplementasi — kolom `users.role` enum dua nilai (migrasi
`2026_10_17_000004`); terverifikasi test: `registers_pelanggan_with_default_role`.

2.2 Persona
Rizky, 22 tahun, mahasiswa, Pelanggan. Rutin bermain futsal tiap pekan. Ingin tahu jam
kosong tanpa harus chat berkali-kali, bisa bayar tanpa datang langsung, dan mendapat
bukti booking.
Bu Sari, 40 tahun, Admin. Mengelola 3 lapangan. Kesulitan merekap booking dari
WhatsApp dan sering salah mencatat. Butuh tampilan jadwal harian yang jelas dan rekap
pembayaran otomatis.
3. Permasalahan dan Peluang

| Masalah | Dampak | Solusi Produk |
|---|---|---|
| Pemesanan manual via<br>chat/telepon | Lambat, tergantung jam<br>admin | Booking online 24 jam |
| Jadwal bentrok | Pelanggan kecewa,<br>reputasi turun | Validasi slot otomatis |

Page 2 of 8

<!-- Page 3 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| Masalah | Dampak | Solusi Produk |
|---|---|---|
| Pembayaran sulit dilacak | Selisih kas, sengketa | Status pembayaran dan riwayat<br>verifikasi terdokumentasi |
| Tidak ada laporan | Sulit evaluasi usaha | Dashboard dan laporan periodik |
| Pelanggan tidak tahu<br>harga/jadwal | Banyak pertanyaan<br>berulang | Informasi publik jadwal dan tarif |

4. Ruang Lingkup
4.1 Dalam Lingkup (In Scope)
Autentikasi dan manajemen akun (pelanggan dan admin).
Manajemen data lapangan, jam operasional, dan tarif.
Pengecekan ketersediaan jadwal dan pemesanan lapangan.
Pembayaran manual: pelanggan menghubungi admin melalui WhatsApp, lalu admin
memverifikasi dan menyetujui atau menolak pembayaran. Tidak menggunakan payment gateway.
Pembatalan dan penjadwalan ulang (reschedule) sesuai aturan.
Notifikasi status booking.
Dashboard admin dan laporan.
Riwayat pemesanan pelanggan.

**Status:** Sebagian — autentikasi/akun, manajemen lapangan, jadwal dan tarif,
pengecekan ketersediaan, booking, pembayaran manual via WhatsApp, verifikasi admin,
notifikasi, dan dashboard admin sudah diimplementasi. Laporan periodik, pembatalan,
reschedule, promo, ulasan, dan booking berulang belum diimplementasi.
4.2 Di Luar Lingkup (Out of Scope) untuk Versi 1.0
Aplikasi mobile native.
Integrasi payment gateway otomatis (misalnya Midtrans) — pembayaran dilakukan manual
melalui WhatsApp dan diverifikasi admin.
Fitur turnamen, matchmaking antar tim, dan sewa perlengkapan.
Sistem multi-cabang atau multi-tenant.

**Status:** Diimplementasi — pembayaran manual via WhatsApp + verifikasi admin;
tidak ada integrasi payment gateway.
5. Fitur Produk dan Prioritas
Prioritas menggunakan metode MoSCoW: Must (wajib), Should (seharusnya), Could
(opsional).

| ID | Fitur | Deskripsi | Prioritas | Status |
|---|---|---|---|---|
| F-01 | Registrasi dan login | Pelanggan mendaftar dan masuk dengan<br>nama, email, nomor HP, dan kata sandi<br>(tanpa verifikasi email) | Must | ✅ Diimplementasi — test<br>`test_new_users_can_register`,<br>`test_users_can_authenticate_using_the_login_screen` |

Page 3 of 8

<!-- Page 4 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Fitur | Deskripsi | Prioritas | Status |
|---|---|---|---|---|
| F-02 | Manajemen lapangan | Admin menambah, mengubah,<br>menonaktifkan lapangan | Must | ✅ Diimplementasi — CRUD admin + unggah foto |
| F-03 | Manajemen jadwal dan<br>tarif | Admin mengatur jam operasional dan tarif<br>per jam (reguler/prime time) | Must | ✅ Diimplementasi — jam operasional 7 hari,<br>blokir slot, dan harga per jam (tarif per hari/<br>prime time belum) |
| F-04 | Cek ketersediaan jadwal | Kalender atau tabel slot per lapangan per<br>tanggal | Must | ✅ Diimplementasi — halaman jadwal publik |
| F-05 | Booking lapangan | Pelanggan memilih lapangan, tanggal, jam,<br>lalu konfirmasi | Must | ✅ Diimplementasi — alur booking + kode unik |
| F-06 | Pencegahan double<br>booking | Slot yang sudah dipesan tidak dapat dipilih<br>lagi | Must | ✅ Diimplementasi — transaksi + uji concurrency (TC-02, TC-03) |
| F-07 | Pembayaran | Pelanggan menghubungi admin via WhatsApp,<br>admin memverifikasi pembayaran | Must | ✅ Diimplementasi — alur WhatsApp +<br>setujui/tolak (`AdminVerificationTest`); tanpa<br>payment gateway |
| F-08 | Manajemen booking oleh<br>admin | Setujui, tolak, ubah, batalkan, dan input<br>booking manual (walk-in) | Must | 🟡 Sebagian — daftar booking + setujui/tolak<br>pembayaran; input walk-in belum |
| F-09 | Riwayat booking | Pelanggan melihat status dan riwayat<br>pemesanan | Must | ✅ Diimplementasi — daftar & detail riwayat |
| F-10 | Pembatalan booking | Pelanggan membatalkan sesuai kebijakan | Should | ⬜ Belum diimplementasi |
| F-11 | Reschedule | Pelanggan mengubah jadwal sebelum<br>batas waktu | Should | ⬜ Belum diimplementasi |
| F-12 | Notifikasi | Email atau notifikasi dalam aplikasi untuk<br>perubahan status | Should | ✅ Diimplementasi — notifikasi in-app |
| F-13 | Dashboard dan laporan | Statistik booking, okupansi, dan<br>pendapatan; ekspor PDF/Excel | Should | 🟡 Sebagian — dashboard statistik;<br>laporan periodik & ekspor belum |
| F-14 | Bukti/e-ticket booking | Kode booking yang dapat ditunjukkan di<br>lokasi | Should | ⬜ Belum diimplementasi<br>(keputusan: tanpa QR, cetak via CSS) |
| F-15 | Promo dan diskon | Kode promo sederhana | Could | ⬜ Belum diimplementasi<br>(tabel `promos` ada, `status` default `aktif`) |
| F-16 | Ulasan dan rating | Pelanggan menilai lapangan | Could | ⬜ Belum diimplementasi<br>(tabel `reviews` ada, 1 ulasan per booking) |
| F-17 | Booking berulang | Jadwal tetap mingguan | Could | ⬜ Belum diimplementasi<br>(atomik, bayar per booking) |

**Status:** F-01…F-07, F-09, dan F-12 sudah diimplementasi; F-08 dan F-13 sebagian;
F-10, F-11, dan F-14…F-17 belum diimplementasi. Pembayaran (F-07) memakai alur WhatsApp
tanpa payment gateway.

Page 4 of 8

<!-- Page 5 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
6. User Stories dan Kriteria Penerimaan
6.1 Pelanggan
US-01. Sebagai pelanggan, saya ingin mendaftar dan login agar dapat memesan lapangan.
Kriteria: pendaftaran memerlukan nama, email, nomor HP, dan kata sandi; email tidak
boleh duplikat; login gagal menampilkan pesan yang jelas. Nomor HP divalidasi regex
`^(08|628)[0-9]{7,12}$`; pendaftaran TANPA verifikasi email (akun langsung aktif,
keputusan desain).
US-02. Sebagai pelanggan, saya ingin melihat jadwal kosong agar bisa memilih waktu yang
sesuai.
Kriteria: slot ditampilkan per lapangan dan per tanggal dengan status tersedia,
terpesan, atau menunggu pembayaran; harga per slot terlihat.
US-03. Sebagai pelanggan, saya ingin memesan lapangan agar mendapat kepastian jadwal
bermain.
Kriteria: pelanggan dapat memilih satu atau beberapa slot berurutan; sistem
menampilkan ringkasan dan total biaya sebelum konfirmasi; booking mendapat kode
unik; slot ditahan sementara (misalnya 30 menit) sampai pembayaran dikonfirmasi.
US-04. Sebagai pelanggan, saya ingin mengonfirmasi pembayaran ke admin agar booking saya
dikonfirmasi.
Kriteria: pelanggan menghubungi admin melalui WhatsApp dengan detail booking terisi
otomatis; admin memverifikasi lalu status berubah menjadi dikonfirmasi atau ditolak.
US-05. Sebagai pelanggan, saya ingin melihat riwayat dan status booking agar dapat
memantau pesanan.
US-06. Sebagai pelanggan, saya ingin membatalkan atau menjadwalkan ulang booking jika
ada perubahan rencana.
Kriteria: dapat dilakukan paling lambat H-1 (atau sesuai kebijakan yang ditetapkan
admin).

**Status (US-01…US-06):** US-01…US-05 sudah diimplementasi (registrasi/login, jadwal,
booking, konfirmasi pembayaran via WhatsApp, dan riwayat). US-06 (pembatalan/reschedule)
belum diimplementasi.

6.2 Admin
US-07. Sebagai admin, saya ingin mengelola data lapangan, jam operasional, dan tarif agar
informasi selalu terkini.
US-08. Sebagai admin, saya ingin melihat dan memverifikasi booking dan pembayaran agar
jadwal akurat.
Kriteria: admin dapat menyetujui atau menolak dengan alasan; status pelanggan ikut
berubah otomatis.
Page 5 of 8

<!-- Page 6 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
US-09. Sebagai admin, saya ingin menginput booking manual untuk pelanggan walk-in atau
via telepon agar semua jadwal tetap tercatat dalam satu sistem.
US-10. Sebagai admin, saya ingin memblokir slot tertentu (perawatan lapangan, acara
khusus) agar tidak dapat dipesan.
US-11. Sebagai admin (peran pemilik digabung dengan admin), saya ingin melihat laporan
booking dan pendapatan per periode agar dapat mengevaluasi usaha.

**Status (US-07…US-11):** US-07, US-08, dan US-10 sudah diimplementasi (kelola lapangan,
jam operasional & harga, verifikasi pembayaran, blokir slot). US-09 (input walk-in) dan
US-11 (laporan periodik) belum diimplementasi.

7. Alur Pengguna Utama
1. Booking: Pelanggan login, pilih tanggal, pilih lapangan dan slot, konfirmasi, lalu sistem
membuat booking berstatus Menunggu Pembayaran.
2. Pembayaran: Pelanggan menghubungi admin melalui WhatsApp untuk konfirmasi
pembayaran, status menjadi Menunggu Verifikasi.
3. Verifikasi: Admin memeriksa pembayaran, lalu status menjadi Dikonfirmasi atau Ditolak.
4. Pelaksanaan: Pelanggan menunjukkan kode booking di lokasi, admin menandai Selesai.
5. Pembatalan otomatis: Booking tanpa pembayaran melewati batas waktu menjadi
Kedaluwarsa dan slot dibuka kembali.
Status Booking
Menunggu Pembayaran → Menunggu Verifikasi → Dikonfirmasi → Selesai. Cabang lain:
Ditolak, Dibatalkan, Kedaluwarsa.

**Status:** Diimplementasi — mesin status booking, alur booking, verifikasi pembayaran
manual, dan kedaluwarsaan otomatis berjalan (`BookingStateMachine`, `ExpiryTest`).

8. Aturan Bisnis
BR-01: Satu slot pada satu lapangan hanya boleh dimiliki oleh satu booking aktif.
BR-02: Durasi minimum sewa 1 jam, dengan kelipatan 1 jam.
BR-03: Slot ditahan maksimal 30 menit sejak booking dibuat; lewat dari itu booking
kedaluwarsa otomatis.
BR-04: Tarif dapat berbeda antara hari kerja, akhir pekan, dan jam prime time.
BR-05: Pembatalan paling lambat H-1; ketentuan pengembalian dana ditentukan admin.
BR-06: Booking tidak dapat dibuat untuk waktu yang sudah lewat.
BR-07: Hanya admin yang dapat memblokir slot dan menginput booking manual.

**Status:** Sebagian — BR-01, BR-02, BR-03, BR-06, dan BR-07 (blokir slot) sudah
diimplementasi; BR-04 (tarif per hari/prime time) dan BR-05 (pembatalan) belum.

9. Kebutuhan Non-Fungsional (Ringkas)
Kinerja: halaman dimuat < 3 detik pada koneksi normal; mendukung minimal 100
pengguna aktif bersamaan.
Page 6 of 8

<!-- Page 7 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
Keamanan: kata sandi di-hash, sesi aman, kontrol akses berbasis peran, proteksi
terhadap SQL injection dan XSS.
Usability: antarmuka responsif (desktop dan mobile), alur booking maksimal 4 langkah.
Ketersediaan: target ≥ 99% uptime.
Kompatibilitas: browser modern (Chrome, Firefox, Edge, Safari versi terbaru).
Rincian lengkap tersedia pada dokumen SRS.

**Status:** Sebagian — sudah diimplementasi: kata sandi di-hash (`password_hash`), RBAC,
rate-limit login, CSRF, validasi input, dan dokumentasi mutu (Pest, Pint, Larastan).
Belum: pengukuran kinerja, uji beban, target uptime, dan backup basis data.

10. Rekomendasi Teknologi (Usulan)

| Lapisan | Usulan | Kondisi aktual |
|---|---|---|
| Frontend | HTML, CSS, JavaScript dengan framework React<br>atau Blade (Laravel) | ✅ Blade (Laravel 13) + Tailwind, Breeze |
| Backend | Laravel (PHP) atau Node.js (Express) | ✅ Laravel 13 (PHP 8.3) |
| Database | MySQL atau PostgreSQL | ✅ MySQL 8 via Docker Compose |
| Autentikasi | Session atau JWT | ✅ Session (Breeze) + middleware `role` |
| Hosting | VPS atau shared hosting dengan HTTPS | ⬜ Docker Compose (nginx) di mesin dev;<br>HTTPS/deploy production menyusul |

Pilihan akhir dapat disesuaikan dengan ketentuan dosen dan kemampuan tim.

**Status:** Diimplementasi — lihat `composer.json` dan `docker-compose.yml`; hosting
production/HTTPS belum.
11. Asumsi, Ketergantungan, dan Risiko
Asumsi: pengelola bersedia beralih ke sistem digital; pelanggan memiliki akses internet;
pembayaran dilakukan manual via WhatsApp. Asumsi/keputusan desain tambahan yang
berlaku: booking maksimal H+30 hari; e-ticket tanpa QR (kode booking dicetak via CSS);
booking walk-in manual langsung dikonfirmasi + lunas; booking berulang dibuat atomik
dengan pembayaran per booking; email notifikasi in-app + Mailpit untuk development
(SMTP asli via `.env`); pembayaran manual via WhatsApp tanpa payment gateway.

| Risiko | Mitigasi |
|---|---|
| Pengguna enggan beralih dari cara manual | Antarmuka sederhana, admin dapat input<br>booking manual |
| Race condition saat dua orang memesan slot<br>yang sama | Transaksi database dan kunci pada slot |
| Pembayaran tidak sesuai/tidak masuk | Verifikasi manual oleh admin dan<br>pencatatan log |
| Waktu pengembangan terbatas | Prioritas MoSCoW, fokus pada fitur Must<br>lebih dulu |

Page 7 of 8

<!-- Page 8 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
12. Rencana Rilis

| Fase | Cakupan | Status / rencana plan |
|---|---|---|
| Fase 1 (MVP) | F-01 sampai F-09 | F-01…F-07 & F-09 ✅; F-08 🟡 |
| Fase 2 | F-10 sampai F-14 | F-12 ✅; F-13 🟡; F-10, F-11, F-14 ⬜ |
| Fase 3 | F-15 sampai F-17 | ⬜ |

**Status:** Sebagian — F-01…F-07, F-09, F-12, dan F-13 sudah diimplementasi; F-08
(sebagian), F-10, F-11, F-14, dan F-15…F-17 belum. Pembayaran memakai alur WhatsApp
tanpa payment gateway.

13. Pemangku Kepentingan

| Peran | Keterangan |
|---|---|
| Product owner / Dosen pembimbing | Menyetujui lingkup dan hasil |
| Tim pengembang | Merancang, membangun, dan menguji sistem |
| Pengguna akhir | Pelanggan dan admin lapangan futsal |

Page 8 of 8
