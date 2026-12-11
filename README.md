# Aplikasi Web "Uang Saku Santri" 🕌

Aplikasi web **Uang Saku Santri** berbasis **Laravel 12**, database **SQLite**, **Blade**, dan **Tailwind CSS**. Aplikasi ini memfasilitasi transparansi keuangan antara Wali Santri dan Pengurus Pesantren. Orang tua dapat memantau sisa saldo anak secara real-time, melakukan top-up saldo via QRIS / Virtual Account / Transfer Manual, serta menerima notifikasi in-app dan bukti transaksi berformat rapi yang dapat dicetak/disimpan PDF serta dikirim langsung ke WhatsApp (`wa.me`).

---

## 🚀 Fitur Utama & Role Sistem

### 1. Wali Santri (Role: `parent`)
- **Self-Registration**: Pendaftaran mandiri melalui halaman `/register` (otomatis ber-role `parent`).
- **Dashboard Multi-Santri**: Menampilkan ringkasan saldo seluruh anak terhubung dan total tabungan.
- **Riwayat Transaksi**: Tabel pencatatan transaksi uang masuk (+) dan keluar (-) dengan status, tanggal, dan nomor referensi unik.
- **Top-Up / Kirim Uang Saku**:
  - Nominal: Min **Rp 10.000**, Max **Rp 5.000.000**.
  - pilihan metode: **QRIS** (Scan QR), **Virtual Account / Bank**, atau **Transfer Manual**.
  - **Sandbox Simulator**: Tombol simulasi bayar instan untuk pengujian lokal.
- **Notifikasi In-App**: Lonceng notifikasi dengan indikator merah jumlah belum dibaca.
- **Bukti Transaksi Printable**: Cetak struk/nota digital & simpan sebagai PDF.
- **Proteksi Akses (403)**: Otorisasi ketat sehingga Wali Santri tidak dapat mengintip data atau bukti anak orang lain.

### 2. Admin Pesantren (Role: `admin`)
- **Akun Khusus Seeder**: Dibuat via database seeder (tidak bisa mendaftar secara publik).
- **Dashboard KPI Pesantren**:
  - Total Uang Titipan Santri yang dipegang Pesantren.
  - Uang Masuk & Uang Keluar Hari Ini.
  - Daftar Saldo Seluruh Santri.
- **CRUD Santri**: Penambahan, edit, dan hapus santri yang dihubungkan dengan akun Wali Santri.
- **Verifikasi Top-Up Manual**: Memeriksa unggahan foto/screenshot bukti transfer Wali Santri, menyetujui (saldo bertambah otomatis), atau menolak pengajuan.
- **Pengeluaran Uang Santri (Withdraw)**:
  - Input santri, jumlah (min **Rp 1.000**), dan **keperluan wajib** (misal: Beli Kitab, Jajan Harian, Laundry, Potong Rambut).
  - **Proteksi Saldo Tidak Boleh Minus**: Transaksi ditolak sistem jika saldo santri tidak mencukupi dengan pesan error informatif.
  - **Atomic DB Transaction**: Menggunakan `DB::transaction()` & `lockForUpdate()` SQLite untuk mencegah saldo ganda / race condition.
- **Kirim Bukti via WhatsApp**: Tombol *"Kirim via WhatsApp"* yang membuka tautan `wa.me` ke nomor HP Wali dengan teks bukti uang keluar yang sudah terformat rapi.

---

## 🛠️ Panduan Instalasi (Dari Nol)

### 1. Kebutuhan Sistem (Prerequisites)
- PHP >= 8.2 (dengan ekstensi `pdo_sqlite` aktif)
- Composer >= 2.x
- Node.js & npm (Opsional jika ingin rebuild asset)

### 2. Langkah-Langkah Install

1. **Clone / Buka Repositori**
   ```bash
   git clone <repository_url>
   cd "e-saku santri bener"
   ```

2. **Install Dependensi Composer**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment (`.env`)**
   Salin berkas `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```

4. **Generate Application Key**
   ```bash
   php artisan key:generate
   ```

5. **Persiapan Database SQLite & Seeder**
   File database SQLite otomatis dibuat di `database/database.sqlite`. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Buat Symlink Storage** (Untuk unggahan bukti transfer manual)
   ```bash
   php artisan storage:link
   ```

7. **Jalankan Development Server**
   ```bash
   php artisan serve
   ```
   Aplikasi dapat diakses di browser melalui URL: `http://127.0.0.1:8000`.

---

## 🔑 Akun Uji Coba (Demo Credentials)

| Role | Email | Password | Keterangan |
|---|---|---|---|
| **Admin Pesantren** | `admin@pesantren.id` | `password123` | Akses penuh dashboard admin, pengeluaran uang, dan verifikasi. |
| **Wali Santri 1** | `parent@gmail.com` | `password123` | Wali dari santri **Ahmad Zaki** (NIS: 2026001) & **Fatimah Az-Zahra**. |
| **Wali Santri 2** | `siti.rahma@gmail.com` | `password123` | Wali dari santri **Muhammad Rayhan**. |

---

## 💳 Konfigurasi Payment Gateway Sandbox

Aplikasi memiliki lapisan Payment Interface terisolasi (`PaymentServiceInterface`) yang dapat dikonfigurasi melalui variabel `.env`:

```env
# Pilihan Driver: mock, manual, midtrans, xendit
PAYMENT_GATEWAY_DRIVER=mock
```

### 1. Mode `mock` (Sandbox Simulator - Default)
- Tidak memerlukan API Key pihak ketiga.
- Menghasilkan payload QRIS & Virtual Account simulasi.
- Terdapat tombol **"Simulasi Bayar Sekarang"** pada halaman instruksi pembayaran yang menembak endpoint webhook `/api/webhooks/mock-trigger` secara otomatis.

### 2. Mode `manual` (Fallback Transfer Bank Manual)
- Wali santri akan mentransfer ke rekening pesantren dan mengunggah foto bukti transfer.
- Admin memeriksa unggahan di menu **Verifikasi Topup** (`/admin/manual-payments`) dan menyetujui transaksi sebelum saldo santri bertambah.

### 3. Mode `midtrans` (Sandbox / Production)
Isi variabel berikut di `.env`:
```env
PAYMENT_GATEWAY_DRIVER=midtrans
MIDTRANS_SERVER_KEY=SB-Mid-server-YOURKEYHERE
MIDTRANS_IS_PRODUCTION=false
```
Endpoint Webhook Midtrans: `http://DOMAIN_ANDA/api/webhooks/payment`

### 4. Mode `xendit` (Sandbox / Production)
Isi variabel berikut di `.env`:
```env
PAYMENT_GATEWAY_DRIVER=xendit
XENDIT_SECRET_KEY=xnd_development_YOURKEYHERE
XENDIT_WEBHOOK_TOKEN=xnd_webhook_token_YOURKEYHERE
```

---

## 📱 Konfigurasi WhatsApp Notification

Secara default, pengiriman WhatsApp menggunakan driver `wa.me` yang membuka obrolan WhatsApp Web / Aplikasi di ponsel Admin dengan teks bukti yang terformat rapi.

Jika ingin menghubungkan ke WhatsApp Gateway API otomatis (contoh: **Fonnte**), ganti konfigurasi di `.env`:

```env
# Pilihan: wa_me atau fonnte
WA_PROVIDER=fonnte
FONNTE_API_KEY=your_fonnte_token_here
```

---

## ⚠️ Penjelasan Bagian Simulasi vs Kebutuhan Uang Sungguhan (Production)

Saat ini aplikasi siap diuji penuh di lingkungan lokal / sandbox. Sebelum digunakan untuk **uang sungguhan (Production)** pada pesantren resmi, perhatikan bagian yang perlu disesuaikan:

1. **Payment Gateway Credentials**:
   - Ganti `MIDTRANS_SERVER_KEY` atau `XENDIT_SECRET_KEY` dari key Sandbox (`SB-Mid-...` / `xnd_development_...`) menjadi Production Key resmi yang sudah terverifikasi KYC bank.
   - Atur `MIDTRANS_IS_PRODUCTION=true`.
2. **Webhook URL & SSL (HTTPS)**:
   - Webhook callback (`/api/webhooks/payment`) wajib menggunakan protokol HTTPS terenkripsi SSL dengan domain publik (misal memakai Ngrok / Cloudflare Tunnel / Server VPS).
3. **WhatsApp Gateway API**:
   - Untuk pengiriman pesan secara otomatis tanpa perlu Admin mengeklik tombol `wa.me`, daftarkan nomor resmi pesantren pada layanan WhatsApp Gateway (misal Fonnte/Wablas) dan masukkan API Token ke `.env`.
4. **Proteksi Storage Bukti**:
   - Pada server produksi, pastikan izin direktori `storage/app/public` dan `public/storage` memiliki otorisasi file permission yang tepat.

---

## 🧪 Menjalankan Pengujian Otomatis (Testing)

Proyek ini dilengkapi dengan suite pengujian otomatis Feature Test:

```bash
php artisan test
```

Pengujian mencakup:
- Pendaftaran wali santri otomatis menjadi role `parent`.
- Otorisasi hak akses 403 saat wali lain membuka bukti santri lain.
- Penolakan transaksi jika saldo tidak mencukupi (saldo tidak boleh minus).
- Pengurangan saldo & pembuatan notifikasi in-app saat pengeluaran uang.
- Pemrosesan *atomic* saldo via webhook.
