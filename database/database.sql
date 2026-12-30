CREATE DATABASE IF NOT EXISTS db_kantin;
USE db_kantin;

-- 1. Tabel Users (Mahasiswa Pembeli & Admin)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    npm VARCHAR(20) NOT NULL UNIQUE,
    alamat TEXT NOT NULL,
    no_telp VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    role ENUM('user', 'admin') DEFAULT 'user',
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Menu Kantin (Untuk Katalog Tamu & Pembelian User)
CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    kategori ENUM('Makanan', 'Minuman') NOT NULL,
    deskripsi TEXT,
    harga INT NOT NULL,
    gambar VARCHAR(255) NOT NULL
);

-- 3. Tabel Pesanan / Pembelian Makanan oleh Mahasiswa
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_menu INT NOT NULL,
    jumlah INT NOT NULL,
    total_harga INT NOT NULL,
    status_pesanan ENUM('Diproses', 'Selesai') DEFAULT 'Diproses',
    tanggal_pesan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE CASCADE
);

-- 4. Tabel Galeri (CRUD User & Admin)
CREATE TABLE galeri (
    id_galeri INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    judul VARCHAR(100) NOT NULL,
    foto VARCHAR(255) NOT NULL,
    status ENUM('Terbit', 'Draf') DEFAULT 'Terbit',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- 5. Tabel Artikel & Ulasan (CRUD User & Admin)
CREATE TABLE artikel (
    id_artikel INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    status ENUM('Terbit', 'Draf', 'Ditinjau') DEFAULT 'Terbit',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- 6. Tabel Kontak (Pesan dari Pengunjung Tamu)
CREATE TABLE kontak (
    id_kontak INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    pesan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Data Awal Menu Kantin (Sesuai Desain)
INSERT INTO menu (nama_menu, kategori, deskripsi, harga, gambar) VALUES
('Nasi Ayam Sambal Matah', 'Makanan', 'Ayam renyah, nasi hangat, dan sambal matah segar.', 18000, 'ayam_matah.jpg'),
('Mi Goreng Kampus', 'Makanan', 'Mi goreng gurih dengan telur dan sayuran.', 15000, 'mi_goreng.jpg'),
('Es Kopi Susu Gula Aren', 'Minuman', 'Espresso dan susu dengan manis gula aren.', 12000, 'kopi_aren.jpg');

-- Akun Admin Default (Password: admin123)
INSERT INTO users (nama_lengkap, npm, alamat, no_telp, email, password, role, status) VALUES
('Administrator Kantin', '00000000', 'Gedung Student Center Lt. 1', '081200000000', 'admin@kantin.id', '$2y$12$0PWbMZmOKxZfM88RylSA3.9JUd9VJKycJ1f5Sx8A8F9bGHAPdcREa', 'admin', 'Aktif');