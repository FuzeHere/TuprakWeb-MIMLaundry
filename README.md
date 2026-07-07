# MIM Laundry — Sistem Manajemen Laundry

Aplikasi manajemen laundry berbasis web dengan PHP & MySQL (XAMPP). Dilengkapi company profile publik, panel admin, portal pelanggan, dan tracking cucian real-time.

---

## 🚀 Fitur

### 🌐 Company Profile (Publik)
- Hero section, layanan, keunggulan, testimoni, kontak
- Desain glassmorphism modern

### 🔐 Autentikasi
- Login & register dengan role (Admin / Pelanggan)
- Session management & password hashing

### 📊 Panel Admin
- Dashboard statistik real-time (Chart.js)
- CRUD pesanan & update status
- Kelola pelanggan, layanan, laporan keuangan
- Pengaturan profil & password

### 👤 Portal Pelanggan
- Dashboard pesanan aktif & notifikasi
- **Tracking cucian** dengan timeline visual
- Buat pesanan baru dengan estimasi otomatis
- Riwayat semua pesanan
- Edit profil & ganti password

### 🎨 UI/UX
- Glassmorphism design (blur, transparansi)
- Palet warna Indigo-Violet
- Google Fonts (Inter)
- Micro-animations & smooth transitions
- Fully responsive (mobile, tablet, desktop)

---

## 🛠️ Teknologi

- **PHP 7.4+** (PDO MySQL)
- **MySQL** (via XAMPP)
- **HTML5 / CSS3 / JavaScript**
- **Chart.js** (CDN) untuk grafik
- **Google Fonts** (Inter)

---

## 📋 Cara Menjalankan

### 1. Pastikan XAMPP Aktif
- Jalankan **Apache** dan **MySQL** di XAMPP Control Panel

### 2. Import Database
```bash
# Via phpMyAdmin: buka http://localhost/phpmyadmin
# Import file: database/mim_laundry.sql

# Atau via terminal:
mysql -u root < database/mim_laundry.sql
```

### 3. Konfigurasi Environment (.env)
Salin berkas `.env.example` menjadi `.env` di root direktori proyek Anda:
```bash
# Salin berkas template env
cp .env.example .env
```
Buka file `.env` dan sesuaikan kredensial koneksi database MySQL (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) jika diperlukan.

### 4. Buka di Browser
Buka browser Anda dan akses aplikasi (nama folder terdeteksi secara otomatis secara dinamis):
```
http://localhost/TuprakWeb/
```

### 5. Jalankan Pengujian Otomatis (TDD / Unit Testing)
Untuk memverifikasi bahwa semua fungsionalitas inti (database, sanitasi, pemformatan, otentikasi) berjalan bebas dari kesalahan:
```bash
php tests/run_tests.php
```

---

## 🔑 Akun Default

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@mimlaundry.com | admin123 |
| Pelanggan | ahmad@email.com | password |
| Pelanggan | siti@email.com | password |

---

## 📁 Struktur Folder

```
TuprakWeb/
├── config/
│   └── database.php              # Koneksi PDO MySQL (mendukung .env & deteksi dinamis)
├── public/                        # Halaman publik
│   ├── index.php                  # Company profile
│   ├── login.php                  # Login
│   └── register.php               # Register pelanggan
├── admin/                         # Panel admin
│   ├── index.php                  # Dashboard
│   ├── orders.php                 # Kelola pesanan (Metode & update status terintegrasi)
│   ├── customers.php              # Kelola pelanggan
│   ├── services.php               # Kelola layanan
│   ├── reports.php                # Laporan
│   └── settings.php               # Pengaturan
├── customer/                      # Portal pelanggan
│   ├── index.php                  # Dashboard
│   ├── track.php                  # Tracking cucian dengan visual timeline yang selaras
│   ├── history.php                # Riwayat pesanan
│   ├── profile.php                # Edit profil
│   └── new-order.php              # Buat pesanan baru
├── includes/                      # Komponen reusable
│   ├── auth.php                   # Auth middleware
│   ├── functions.php              # Helper functions (dengan perbaikan tipe nullable)
│   ├── header.php                 # Template header (dengan cache-busting CSS v=1.1)
│   ├── footer.php                 # Template footer (dengan public footer hijau estetik)
│   ├── sidebar-admin.php          # Sidebar admin
│   └── sidebar-customer.php       # Sidebar pelanggan
├── assets/
│   ├── css/
│   │   ├── style.css              # Stylesheet utama
│   │   └── public.css             # Styles company profile (footer warna lembut terintegrasi)
│   ├── js/
│   │   └── app.js                 # JavaScript pendukung interaktif
│   └── img/
│       └── logo.jpg               # Logo
├── database/
│   └── mim_laundry.sql            # Database schema & seed
├── tests/
│   └── run_tests.php             # Skrip testing otomatis (TDD)
├── .env                          # Pengaturan database lokal (diabaikan git)
├── .env.example                  # Templat variabel lingkungan database
├── .gitignore                    # Berkas konfigurasi abaikan Git
├── index.php                      # Root redirect
└── README.md                      # Dokumentasi
```

---

## 📄 License

© 2026 MIM Laundry. All rights reserved.
