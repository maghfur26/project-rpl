<!-- Page 1 -->

# PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
Product Requirements Document (PRD)
Pengembangan Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
untuk Efisiensi Pengelolaan Jadwal
Mata Kuliah: Rekayasa Perangkat Lunak | Versi 1.0 | Oktober 2026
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
| Pemilik (Owner) | Melihat laporan pendapatan dan statistik<br>(opsional, dapat digabung dengan Admin) |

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
| Pembayaran sulit dilacak | Selisih kas, sengketa | Status pembayaran dan bukti<br>transfer terdokumentasi |
| Tidak ada laporan | Sulit evaluasi usaha | Dashboard dan laporan periodik |
| Pelanggan tidak tahu<br>harga/jadwal | Banyak pertanyaan<br>berulang | Informasi publik jadwal dan tarif |

4. Ruang Lingkup
4.1 Dalam Lingkup (In Scope)
Autentikasi dan manajemen akun (pelanggan dan admin).
Manajemen data lapangan, jam operasional, dan tarif.
Pengecekan ketersediaan jadwal dan pemesanan lapangan.
Pembayaran dengan unggah bukti transfer dan verifikasi admin.
Pembatalan dan penjadwalan ulang (reschedule) sesuai aturan.
Notifikasi status booking.
Dashboard admin dan laporan.
Riwayat pemesanan pelanggan.
4.2 Di Luar Lingkup (Out of Scope) untuk Versi 1.0
Aplikasi mobile native.
Integrasi payment gateway otomatis (disiapkan sebagai pengembangan lanjutan).
Fitur turnamen, matchmaking antar tim, dan sewa perlengkapan.
Sistem multi-cabang atau multi-tenant.
5. Fitur Produk dan Prioritas
Prioritas menggunakan metode MoSCoW: Must (wajib), Should (seharusnya), Could
(opsional).

| ID | Fitur | Deskripsi | Prioritas |
|---|---|---|---|
| F-01 | Registrasi dan login | Pelanggan mendaftar dan masuk dengan<br>email dan kata sandi | Must |

Page 3 of 8

<!-- Page 4 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web

| ID | Fitur | Deskripsi | Prioritas |
|---|---|---|---|
| F-02 | Manajemen lapangan | Admin menambah, mengubah,<br>menonaktifkan lapangan | Must |
| F-03 | Manajemen jadwal dan<br>tarif | Admin mengatur jam operasional dan tarif<br>per jam (reguler/prime time) | Must |
| F-04 | Cek ketersediaan jadwal | Kalender atau tabel slot per lapangan per<br>tanggal | Must |
| F-05 | Booking lapangan | Pelanggan memilih lapangan, tanggal, jam,<br>lalu konfirmasi | Must |
| F-06 | Pencegahan double<br>booking | Slot yang sudah dipesan tidak dapat dipilih<br>lagi | Must |
| F-07 | Pembayaran | Unggah bukti transfer, admin<br>memverifikasi | Must |
| F-08 | Manajemen booking oleh<br>admin | Setujui, tolak, ubah, batalkan, dan input<br>booking manual (walk-in) | Must |
| F-09 | Riwayat booking | Pelanggan melihat status dan riwayat<br>pemesanan | Must |
| F-10 | Pembatalan booking | Pelanggan membatalkan sesuai kebijakan | Should |
| F-11 | Reschedule | Pelanggan mengubah jadwal sebelum<br>batas waktu | Should |
| F-12 | Notifikasi | Email atau notifikasi dalam aplikasi untuk<br>perubahan status | Should |
| F-13 | Dashboard dan laporan | Statistik booking, okupansi, dan<br>pendapatan; ekspor PDF/Excel | Should |
| F-14 | Bukti/e-ticket booking | Kode booking yang dapat ditunjukkan di<br>lokasi | Should |
| F-15 | Promo dan diskon | Kode promo sederhana | Could |
| F-16 | Ulasan dan rating | Pelanggan menilai lapangan | Could |
| F-17 | Booking berulang | Jadwal tetap mingguan | Could |

Page 4 of 8

<!-- Page 5 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
6. User Stories dan Kriteria Penerimaan
6.1 Pelanggan
US-01. Sebagai pelanggan, saya ingin mendaftar dan login agar dapat memesan lapangan.
Kriteria: pendaftaran memerlukan nama, email, nomor HP, dan kata sandi; email tidak
boleh duplikat; login gagal menampilkan pesan yang jelas.
US-02. Sebagai pelanggan, saya ingin melihat jadwal kosong agar bisa memilih waktu yang
sesuai.
Kriteria: slot ditampilkan per lapangan dan per tanggal dengan status tersedia,
terpesan, atau menunggu pembayaran; harga per slot terlihat.
US-03. Sebagai pelanggan, saya ingin memesan lapangan agar mendapat kepastian jadwal
bermain.
Kriteria: pelanggan dapat memilih satu atau beberapa slot berurutan; sistem
menampilkan ringkasan dan total biaya sebelum konfirmasi; booking mendapat kode
unik; slot ditahan sementara (misalnya 30 menit) sampai pembayaran diunggah.
US-04. Sebagai pelanggan, saya ingin mengunggah bukti pembayaran agar booking saya
dikonfirmasi.
Kriteria: format gambar atau PDF, maksimal 2 MB; status berubah menjadi menunggu
verifikasi.
US-05. Sebagai pelanggan, saya ingin melihat riwayat dan status booking agar dapat
memantau pesanan.
US-06. Sebagai pelanggan, saya ingin membatalkan atau menjadwalkan ulang booking jika
ada perubahan rencana.
Kriteria: dapat dilakukan paling lambat H-1 (atau sesuai kebijakan yang ditetapkan
admin).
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
US-11. Sebagai admin atau pemilik, saya ingin melihat laporan booking dan pendapatan per
periode agar dapat mengevaluasi usaha.
7. Alur Pengguna Utama
1. Booking: Pelanggan login, pilih tanggal, pilih lapangan dan slot, konfirmasi, lalu sistem
membuat booking berstatus Menunggu Pembayaran.
2. Pembayaran: Pelanggan mengunggah bukti transfer, status menjadi Menunggu
Verifikasi.
3. Verifikasi: Admin memeriksa bukti, lalu status menjadi Dikonfirmasi atau Ditolak.
4. Pelaksanaan: Pelanggan menunjukkan kode booking di lokasi, admin menandai Selesai.
5. Pembatalan otomatis: Booking tanpa pembayaran melewati batas waktu menjadi
Kedaluwarsa dan slot dibuka kembali.
Status Booking
Menunggu Pembayaran → Menunggu Verifikasi → Dikonfirmasi → Selesai. Cabang lain:
Ditolak, Dibatalkan, Kedaluwarsa.
8. Aturan Bisnis
BR-01: Satu slot pada satu lapangan hanya boleh dimiliki oleh satu booking aktif.
BR-02: Durasi minimum sewa 1 jam, dengan kelipatan 1 jam.
BR-03: Slot ditahan maksimal 30 menit sejak booking dibuat; lewat dari itu booking
kedaluwarsa otomatis.
BR-04: Tarif dapat berbeda antara hari kerja, akhir pekan, dan jam prime time.
BR-05: Pembatalan paling lambat H-1; ketentuan pengembalian dana ditentukan admin.
BR-06: Booking tidak dapat dibuat untuk waktu yang sudah lewat.
BR-07: Hanya admin yang dapat memblokir slot dan menginput booking manual.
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
10. Rekomendasi Teknologi (Usulan)

| Lapisan | Usulan |
|---|---|
| Frontend | HTML, CSS, JavaScript dengan framework React<br>atau Blade (Laravel) |
| Backend | Laravel (PHP) atau Node.js (Express) |
| Database | MySQL atau PostgreSQL |
| Autentikasi | Session atau JWT |
| Hosting | VPS atau shared hosting dengan HTTPS |

Pilihan akhir dapat disesuaikan dengan ketentuan dosen dan kemampuan tim.
11. Asumsi, Ketergantungan, dan Risiko
Asumsi: pengelola bersedia beralih ke sistem digital; pelanggan memiliki akses internet;
pembayaran awal masih berupa transfer manual.

| Risiko | Mitigasi |
|---|---|
| Pengguna enggan beralih dari cara manual | Antarmuka sederhana, admin dapat input<br>booking manual |
| Race condition saat dua orang memesan slot<br>yang sama | Transaksi database dan kunci pada slot |
| Bukti pembayaran palsu | Verifikasi manual oleh admin dan<br>pencatatan log |
| Waktu pengembangan terbatas | Prioritas MoSCoW, fokus pada fitur Must<br>lebih dulu |

Page 7 of 8

<!-- Page 8 -->

PRD - Sistem Informasi Booking Lapangan Futsal Terintegrasi Berbasis Web
12. Rencana Rilis

| Fase | Cakupan |
|---|---|
| Fase 1 (MVP) | F-01 sampai F-09 |
| Fase 2 | F-10 sampai F-14 |
| Fase 3 | F-15 sampai F-17 dan integrasi payment gateway |

13. Pemangku Kepentingan

| Peran | Keterangan |
|---|---|
| Product owner / Dosen pembimbing | Menyetujui lingkup dan hasil |
| Tim pengembang | Merancang, membangun, dan menguji sistem |
| Pengguna akhir | Pelanggan dan admin lapangan futsal |

Page 8 of 8
