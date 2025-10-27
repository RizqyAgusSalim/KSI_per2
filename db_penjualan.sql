-- Database: db_penjualan
CREATE DATABASE IF NOT EXISTS db_penjualan;
USE db_penjualan;

-- Tabel pelanggan
CREATE TABLE pelanggan (
    id_pelanggan INT(11) PRIMARY KEY AUTO_INCREMENT,
    nama_pelanggan VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    alamat TEXT
);

-- Tabel produk
CREATE TABLE produk (
    id_produk INT(11) PRIMARY KEY AUTO_INCREMENT,
    kode_produk VARCHAR(20) UNIQUE NOT NULL,
    nama_produk VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    stok INT(11) NOT NULL DEFAULT 0
);

-- Tabel transaksi
CREATE TABLE transaksi (
    id_transaksi INT(11) PRIMARY KEY AUTO_INCREMENT,
    tanggal_transaksi DATE NOT NULL,
    id_pelanggan INT(11) NOT NULL,
    total_harga DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
);

-- Tabel detail_transaksi
CREATE TABLE detail_transaksi (
    id_detail INT(11) PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT(11) NOT NULL,
    id_produk INT(11) NOT NULL,
    jumlah INT(11) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
);

-- Tabel users untuk login (bonus)
CREATE TABLE users (
    id_user INT(11) PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL
);

-- Insert data sample
INSERT INTO pelanggan (nama_pelanggan, email, no_hp, alamat) VALUES
('Ahmad Yani', 'ahmad@email.com', '081234567890', 'Jl. Merdeka No. 10, Jakarta'),
('Siti Nurhaliza', 'siti@email.com', '082345678901', 'Jl. Sudirman No. 25, Bandung'),
('Budi Santoso', 'budi@email.com', '083456789012', 'Jl. Gatot Subroto No. 5, Surabaya');

INSERT INTO produk (kode_produk, nama_produk, kategori, harga, stok) VALUES
('PRD001', 'Laptop ASUS', 'Elektronik', 7500000.00, 15),
('PRD002', 'Mouse Wireless', 'Elektronik', 150000.00, 50),
('PRD003', 'Keyboard Mechanical', 'Elektronik', 500000.00, 30),
('PRD004', 'Monitor LED 24"', 'Elektronik', 2000000.00, 20),
('PRD005', 'Flashdisk 32GB', 'Elektronik', 75000.00, 100);

INSERT INTO users (username, password, role, nama_lengkap) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator'),
('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 'Kasir Satu');
-- Password default: password