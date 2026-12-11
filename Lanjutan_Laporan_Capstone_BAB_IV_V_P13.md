# LANJUTAN LAPORAN CAPSTONE PROJECT (PERTEMUAN 13: IMPLEMENTASI & UJI COBA)

**Judul:** Sistem Informasi Manajemen Keuangan dan Monitoring Uang Saku Santri Berbasis Web untuk Meningkatkan Transparansi Wali Santri (Studi Kasus: Pondok Pesantren Darussalam)  
**Tim Penyusun:** M Saeful (23051450276), Delvan Alfariz (23051450267), M Ridho Subhan (23051450270)  
**Cakupan:** BAB IV (Perancangan Solusi) dan BAB V (Implementasi, Pengujian, dan Evaluasi)

---

## BAB IV. PERANCANGAN SOLUSI

### 4.1 Konsep Solusi
Berdasarkan hasil analisis akar permasalahan menggunakan diagram Fishbone dan penetapan prioritas masalah pada Bab III, tiga permasalahan utama yang harus diselesaikan di Pondok Pesantren Darussalam adalah pencatatan uang saku yang masih manual dan rawan salah hitung (P1), ketidaktersediaan informasi saldo dan riwayat penggunaan uang secara cepat bagi wali santri (P2), serta tidak tersedianya rekapitulasi saldo dan jejak audit transaksi (P3). Untuk menjawab permasalahan tersebut, tim merancang solusi berupa aplikasi web bernama **E-Saku Santri** yang berfungsi sebagai pusat pencatatan transaksi uang saku santri sekaligus portal pemantauan mandiri bagi wali santri.

Konsep solusi dirancang dengan prinsip pemisahan tanggung jawab (*separation of duties*) dan transparansi penuh antara dua peran pengguna utama, yaitu **Wali Santri (`parent`)** dan **Admin Pesantren (`admin`)**.

| Kode | Permasalahan Utama (Bab III) | Solusi pada E-Saku Santri | Kebutuhan Terkait |
|---|---|---|---|
| P1 | Pencatatan uang santri masih manual pada buku kas sehingga rawan salah hitung | Pencatatan transaksi digital otomatis dengan transaksi basis data atomik (`DB::transaction`) dan penguncian baris (`lockForUpdate`) serta validasi saldo tidak boleh negatif | F04, F10, F11, F12, NF03 |
| P2 | Wali santri tidak memperoleh informasi saldo dan penggunaan uang anak secara cepat | Portal web khusus wali santri dengan dashboard saldo multi-santri *real-time*, riwayat transaksi beserta keperluan, notifikasi dalam aplikasi, dan bukti kirim via WhatsApp | F01, F03, F13, F15, F16 |
| P3 | Tidak tersedia rekapitulasi saldo dan jejak audit transaksi | Dashboard KPI admin (total dana titipan, uang masuk/keluar harian, antrean verifikasi) serta pencatatan nomor referensi unik (`ref`) dan aktor pelaku pada setiap transaksi | F17, F18, NF07 |
| P4 | Bukti transaksi berbentuk kertas mudah hilang dan tidak terarsip | Penerbitan struk/bukti transaksi digital otomatis yang tersimpan permanen di basis data dan dapat dicetak atau disimpan sebagai PDF | F08, F14 |
| P5 | Uang tunai disimpan dalam jumlah besar dan transfer tercampur ke rekening pribadi | Mekanisme *top up* melalui transfer bank manual ke rekening resmi pesantren dengan unggah bukti transfer dan verifikasi admin sebelum saldo bertambah | F05, F06, F07, F09 |

*Tabel 4.1 Keterkaitan Permasalahan dengan Konsep Solusi E-Saku Santri*

### 4.2 Arsitektur Sistem/Solusi
Aplikasi web E-Saku Santri dirancang menggunakan pola arsitektur **Model-View-Controller (MVC)** berbasis *framework* Laravel 12 yang dilengkapi dengan **Service Layer Pattern** untuk memisahkan logika layanan eksternal, yaitu layanan pembayaran (`PaymentManager`) dan layanan pengiriman pesan WhatsApp (`WhatsAppManager`). Pemisahan lapisan layanan ini memungkinkan pesantren menggunakan metode transfer bank manual pada tahap implementasi awal, namun tetap siap beralih ke kanal pembayaran otomatis (seperti Midtrans atau Xendit) maupun WhatsApp API (Fonnte) cukup melalui konfigurasi berkas `.env` tanpa mengubah kode pengendali utama.

*(Lihat Gambar 4.1 Arsitektur Sistem Informasi E-Saku Santri pada versi PDF)*

### 4.3 Perancangan Proses
Perancangan proses bisnis sistem dimodelkan menggunakan **Use Case Diagram** (Gambar 4.2) untuk memetakan interaksi aktor **Wali Santri** (Registrasi, Login/Logout, Pantau Saldo Multi-Santri, Top-Up & Unggah Bukti, Baca Notifikasi, Riwayat & Cetak Bukti) dan **Admin Pesantren** (Login/Logout, Dashboard KPI, CRUD Data Santri, Verifikasi Top-Up Manual, Catat Pengeluaran & Kirim WA, Riwayat & Cetak Bukti), serta **Activity Diagram** (Gambar 4.3) untuk alur pengeluaran uang santri dengan pengecekan kecukupan saldo dan transaksi atomik.

### 4.4 Perancangan Data
Basis data relasional terdiri atas **5 tabel inti aplikasi** (`users`, `students`, `transactions`, `payments`, `notifications`) serta 8 tabel sistem bawaan Laravel 12.

| Nama Tabel | Kolom Kunci & Relasi | Kolom Utama & Tipe Data | Fungsi Tabel |
|---|---|---|---|
| `users` | PK: `id`, UK: `email` | `name`, `phone`, `role` (admin/parent), `password` (bcrypt) | Menyimpan data akun admin pesantren dan wali santri |
| `students` | PK: `id`, FK: `parent_id`, UK: `nis` | `name`, `room`, `balance` (bigInteger, default 0) | Menyimpan profil santri dan saldo uang saku berjalan |
| `transactions` | PK: `id`, UK: `ref`, FK: `student_id`, `user_id` | `type` (topup/withdraw), `amount`, `balance_after`, `method`, `status`, `note`, `proof_image` | Mencatat seluruh mutasi uang masuk dan keluar beserta jejak audit |
| `payments` | PK: `id`, FK: `transaction_id` | `provider`, `provider_ref`, `amount`, `status`, `payment_code`, `expires_at`, `paid_at`, `raw_payload` (json) | Menyimpan detail instruksi dan status pembayaran top up |
| `notifications` | PK: `id`, FK: `user_id`, `transaction_id` | `title`, `body`, `read_at` (timestamp) | Menyimpan notifikasi dalam aplikasi dan status baca wali santri |

*Tabel 4.2 Kamus Data Ringkas Tabel Inti Basis Data E-Saku Santri*

### 4.5 Perancangan UI/UX
Antarmuka dirancang *mobile-first responsive* dengan palet warna identitas pesantren: hijau zamrud (`emerald-900`), kuning emas (`amber-400/500`), dan latar terang (`slate-50`). Fitur UX utama meliputi navigasi berbasis peran, pencarian cepat (*searchable dropdown*) pada pemilihan akun wali santri dan santri, kotak saldo real-time dengan tombol pintas nominal/keperluan, serta nota digital siap cetak (`@media print`).

### 4.6 Perancangan Dashboard Ringkasan Keuangan (KPI Pesantren)
Dashboard Admin menampilkan 4 indikator kinerja utama secara *real-time*: Total Dana Titipan Santri (`students.balance`), Total Uang Masuk Hari Ini, Total Uang Keluar Hari Ini, dan Jumlah Antrean Verifikasi Manual (`pending`).

### 4.7 Spesifikasi Solusi
* **Bahasa & Framework:** PHP 8.2+, Laravel 12.x, Blade Template Engine
* **Antarmuka:** Tailwind CSS, Vanilla JavaScript (ES6)
* **Basis Data:** SQLite 3 (portable) dengan kompatibilitas penuh ke MySQL/MariaDB
* **Keamanan:** Bcrypt password hashing, CSRF token, Role Middleware (403 Forbidden), `DB::transaction` + `lockForUpdate`
* **Integrasi:** `PaymentServiceInterface` (Manual Transfer aktif; siap Midtrans/Xendit) dan `WhatsAppServiceInterface` (`wa.me` aktif; siap Fonnte)

---

## BAB V. IMPLEMENTASI, PENGUJIAN, DAN EVALUASI

### 5.1 Lingkungan Implementasi
* **Sistem Operasi:** Microsoft Windows 11 (64-bit)
* **Runtime & Server:** PHP 8.2.12 (ZTS x64), Composer 2.x, Laravel Artisan Server (`127.0.0.1:8000`)
* **Basis Data:** SQLite 3.39.2 (`database/database.sqlite` — 13 tabel termigrasi)
* **Tools:** Visual Studio Code, Node.js v26.1.0, Vite, Git, Google Chrome DevTools, PHPUnit 11.5

### 5.2 Implementasi Sistem/Produk
Seluruh 18 kebutuhan fungsional (F01–F18) telah diimplementasikan melalui `AuthController`, `Admin\DashboardController`, `Admin\StudentController` (dilengkapi *searchable dropdown* wali santri), `Admin\ManualPaymentController`, `Admin\WithdrawalController`, `Admin\TransactionController`, `Parent\DashboardController`, `Parent\TopupController`, `Parent\TransactionController`, dan `Parent\NotificationController`.

### 5.3 Implementasi Database
Migrasi dijalankan via `php artisan migrate:fresh --seed` membentuk 13 tabel (5 tabel inti aplikasi + 8 tabel sistem Laravel) beserta data *seeder* demo (1 admin, 2 wali santri, 3 santri).

### 5.4 Implementasi Ringkasan Keuangan (KPI Dashboard)
Agregasi saldo titipan, mutasi harian, dan antrean verifikasi dihitung langsung di `Admin\DashboardController` dengan format angka `tabular-nums`.

### 5.5 Hasil Produk
Produk akhir tahap Pertemuan 13 berupa aplikasi web **E-Saku Santri** fungsional penuh yang telah melalui perbaikan iterasi prototipe (termasuk penambahan fitur *live search* akun wali santri pada form Tambah dan Edit Santri).

### 5.6 Pengujian
Pengujian dilakukan dengan **Black-Box Testing** (12 skenario utama) dan **Automated Feature Testing** (`tests/Feature/AllowanceTest.php`).

| No | Skenario Pengujian | Expected | Actual | Status |
|---|---|---|---|---|
| 1 | Registrasi akun wali santri baru (F01) | Role otomatis `parent`, redirect ke dashboard wali | Role tersimpan `parent`, password terenkripsi, redirect sesuai | **Valid** |
| 2 | Login & pembatasan lintas peran (F02) | Wali ditolak mengakses rute `/admin/*` | Diblokir dengan HTTP 403 Forbidden | **Valid** |
| 3 | Wali mengakses struk anak milik wali lain (NF02) | Ditolak dengan status HTTP 403 | Menampilkan 403 Akses Ditolak | **Valid** |
| 4 | Tambah santri dengan live-search akun wali (F04) | Filter nama/email/HP bekerja dan data tersimpan | Live search akurat, santri terhubung ke wali | **Valid** |
| 5 | Pengajuan top-up Rp100.000 (F05–F07) | Transaksi `pending` dengan `ref` unik & instruksi rekening | Transaksi & instruksi rekening tampil rapi | **Valid** |
| 6 | Unggah foto bukti transfer (F08) | File tersimpan di `storage/proofs` & muncul di antrean admin | File tersimpan dan tampil pada menu Verifikasi Topup | **Valid** |
| 7 | Admin menyetujui top-up manual (F09–F10) | Status `success`, saldo bertambah atomik, notifikasi wali | Saldo bertambah tepat Rp100.000 & notifikasi masuk | **Valid** |
| 8 | Admin menolak top-up manual (F09) | Status `failed`, saldo tetap, alasan tercatat | Status `failed`, saldo tidak berubah | **Valid** |
| 9 | Pengeluaran Rp30.000 dari saldo Rp100.000 (F11) | Saldo menjadi Rp70.000 & notifikasi wali terbuat | Saldo Rp70.000, struk terbit, notifikasi terbuat | **Valid** |
| 10 | Pengeluaran Rp50.000 saat saldo Rp20.000 (F12, NF03) | Ditolak sistem, saldo tetap Rp20.000 | Pesan error sisa saldo tampil, saldo tetap Rp20.000 | **Valid** |
| 11 | Kirim bukti via WhatsApp (F16) | Membuka tautan `wa.me` terformat ke nomor wali | Pesan otomatis berisi santri, nominal, keperluan, sisa saldo | **Valid** |
| 12 | Cetak/simpan bukti transaksi PDF (F14) | Tampilan cetak bersih tanpa menu navigasi | Nota digital tercetak rapi siap PDF | **Valid** |

*Tabel 5.3 Hasil Pengujian Fungsional Black-Box Aplikasi E-Saku Santri*

### 5.7 Evaluasi Pengguna
Uji coba prototipe terbatas menghasilkan masukan perbaikan pada dropdown pemilihan wali santri yang telah langsung disempurnakan menjadi *searchable select*. Pengumpulan kuesioner penuh *System Usability Scale* (SUS) dijadwalkan rampung pada minggu ke-14.

### 5.8 Analisis Hasil
Seluruh 12 skenario pengujian fungsional dan aturan bisnis lulus **100% (Valid)**. Keterbatasan sementara pada tahap Pertemuan 13: aplikasi masih berjalan di lingkungan lokal (menunggu *deployment* M15), pengumpulan data SUS penuh dijadwalkan M14, dan pembayaran menggunakan jalur transfer manual terverifikasi admin sesuai ruang lingkup.
