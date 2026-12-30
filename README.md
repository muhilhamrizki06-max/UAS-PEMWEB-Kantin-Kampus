# Kantin Kampus — Sistem Informasi & Pemesanan Kantin

Aplikasi web berbasis PHP Native + MySQL (XAMPP) dan Bootstrap 5 untuk operasional Kantin Kampus.

## Fitur Utama

### 1. Pengunjung Tamu (`index.php`)
- Beranda & katalog menu makanan/minuman
- Profil & jam operasional kantin
- Galeri suasana kantin
- Artikel & ulasan mahasiswa (dilengkapi foto dan modal detail)
- Formulir kontak pengunjung
- Pendaftaran pembeli dengan validasi lengkap & Captcha SVG (`auth/register.php`, `auth/captcha.php`)

### 2. Pembeli / Mahasiswa (`dashboard/dashboard_user.php`)
- Edit profil & foto profil
- Pemesanan makanan & riwayat transaksi
- CRUD Galeri pribadi (`Terbit` / `Draf`)
- CRUD Artikel & Ulasan pribadi beserta unggah/ganti/hapus foto

### 3. Admin (`dashboard/dashboard_admin.php`)
- Ringkasan KPI & grafik Chart.js (aktivitas harian 7 hari terakhir & komposisi konten)
- CRUD Pengguna (pembeli & admin)
- CRUD Menu Kantin (makanan/minuman + upload gambar)
- Kelola status pesanan (`Diproses` / `Selesai`)
- CRUD & moderasi Galeri serta Artikel/Ulasan
- Kotak masuk pesan kontak pengunjung

## Struktur Folder

```text
Projek UAS PEMWEB/
├── index.php
├── config/
│   └── koneksi.php
├── layouts/
│   ├── header.php
│   └── footer.php
├── auth/
│   ├── captcha.php
│   ├── login.php
│   ├── logout.php
│   ├── proses_login.php
│   ├── proses_register.php
│   └── register.php
├── dashboard/
│   ├── dashboard_admin.php
│   └── dashboard_user.php
├── database/
│   └── database.sql
└── img/
```

## Cara Menjalankan (XAMPP)

1. Letakkan folder project di dalam `htdocs` (mis. `D:\XAMPP\htdocs\pemrogweb2_1\Projek UAS PEMWEB`).
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu import `database/database.sql`.
4. Akses aplikasi di browser:
   `http://localhost/pemrogweb2_1/Projek%20UAS%20PEMWEB/`

## Akun Admin Default

- **Email / NPM:** `admin@kantin.id` atau `00000000`
- **Kata sandi:** `admin123`
