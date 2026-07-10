-- ============================================
-- MIM Laundry Database Schema
-- ============================================

-- CREATE DATABASE IF NOT EXISTS mim_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE mim_laundry;

-- ============================================
-- Table: users
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- Table: services
-- ============================================
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL,
    estimated_days INT NOT NULL DEFAULT 2,
    description TEXT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- Table: orders
-- ============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    service_id INT NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending','washing','drying','ironing','ready','delivered') NOT NULL DEFAULT 'pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estimated_done DATETIME DEFAULT NULL,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- Table: order_tracking
-- ============================================
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    note TEXT DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- Table: payments
-- ============================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cash','transfer','ewallet') NOT NULL DEFAULT 'cash',
    status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- Seed Data
-- ============================================

-- Admin user (password: admin123)
INSERT INTO users (name, email, phone, password, role, address) VALUES
('Admin MIM', 'admin@mimlaundry.com', '081234567890', '$2y$10$wzzRVCSZRpio8pPVwUImHO4gDOSz1v1oBQVr60tb69cIUbjTNJwVW', 'admin', 'Jl. Laundry No. 1, Makassar');

-- Sample customers (password: password)
INSERT INTO users (name, email, phone, password, role, address) VALUES
('Ahmad Rizki', 'ahmad@email.com', '081111111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Jl. Merdeka No. 10, Makassar'),
('Siti Nurhaliza', 'siti@email.com', '082222222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Jl. Sudirman No. 25, Bandung'),
('Rahma Aulia', 'rahma@email.com', '083333333333', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Jl. Gatot Subroto No. 5, Surabaya'),
('Budi Santoso', 'budi@email.com', '084444444444', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Jl. Diponegoro No. 8, Yogyakarta'),
('Dewi Lestari', 'dewi@email.com', '085555555555', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Jl. Ahmad Yani No. 15, Semarang'),
('Pelanggan Anonim', 'anon@mimlaundry.com', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Walk-in (Tanpa Akun)');

-- Services
INSERT INTO services (name, price_per_kg, estimated_days, description, is_active) VALUES
('Cuci Biasa', 7000.00, 3, 'Layanan cuci standar dengan deterjen berkualitas. Cocok untuk pakaian sehari-hari.', 1),
('Cuci Setrika', 10000.00, 3, 'Cuci bersih dan setrika rapi. Pakaian siap pakai langsung.', 1),
('Express', 15000.00, 1, 'Layanan kilat selesai dalam 1 hari. Prioritas utama pengerjaan.', 1),
('Dry Clean', 25000.00, 4, 'Perawatan khusus untuk pakaian premium, jas, gaun, dan bahan sensitif.', 1),
('Cuci Sepatu', 30000.00, 3, 'Layanan cuci sepatu menyeluruh termasuk sol dan bagian dalam.', 1);

-- Sample orders
INSERT INTO orders (order_code, customer_id, service_id, weight_kg, total_price, status, notes, created_at, estimated_done) VALUES
('MIM-20260625-001', 2, 1, 3.50, 24500.00, 'delivered', 'Pisahkan warna putih', '2026-06-25 08:30:00', '2026-06-28'),
('MIM-20260626-001', 3, 2, 5.00, 50000.00, 'delivered', NULL, '2026-06-26 09:15:00', '2026-06-29'),
('MIM-20260627-001', 4, 3, 2.00, 30000.00, 'delivered', 'Butuh cepat', '2026-06-27 10:00:00', '2026-06-28'),
('MIM-20260628-001', 5, 1, 4.00, 28000.00, 'ready', NULL, '2026-06-28 11:30:00', '2026-07-01'),
('MIM-20260628-002', 6, 2, 6.50, 65000.00, 'ironing', 'Handle with care', '2026-06-28 14:00:00', '2026-07-01'),
('MIM-20260629-001', 2, 4, 1.50, 37500.00, 'drying', 'Jas kerja', '2026-06-29 08:00:00', '2026-07-03'),
('MIM-20260629-002', 3, 1, 7.00, 49000.00, 'washing', NULL, '2026-06-29 13:00:00', '2026-07-02'),
('MIM-20260630-001', 4, 2, 3.00, 30000.00, 'washing', NULL, '2026-06-30 09:00:00', '2026-07-03'),
('MIM-20260701-001', 5, 3, 4.50, 67500.00, 'pending', 'Seragam kantor', '2026-07-01 07:30:00', '2026-07-02'),
('MIM-20260701-002', 6, 5, 2.00, 60000.00, 'pending', 'Sepatu putih', '2026-07-01 08:00:00', '2026-07-04');

-- Update completed_at for delivered orders
UPDATE orders SET completed_at = '2026-06-28 16:00:00' WHERE order_code = 'MIM-20260625-001';
UPDATE orders SET completed_at = '2026-06-29 17:00:00' WHERE order_code = 'MIM-20260626-001';
UPDATE orders SET completed_at = '2026-06-28 14:00:00' WHERE order_code = 'MIM-20260627-001';

-- Order tracking history
INSERT INTO order_tracking (order_id, status, note, updated_by, created_at) VALUES
(1, 'pending', 'Pesanan diterima', 1, '2026-06-25 08:30:00'),
(1, 'washing', 'Mulai dicuci', 1, '2026-06-25 10:00:00'),
(1, 'drying', 'Proses pengeringan', 1, '2026-06-26 08:00:00'),
(1, 'ready', 'Siap diambil', 1, '2026-06-27 16:00:00'),
(1, 'delivered', 'Sudah diambil pelanggan', 1, '2026-06-28 16:00:00'),
(9, 'pending', 'Pesanan baru diterima', 1, '2026-07-01 07:30:00'),
(10, 'pending', 'Pesanan baru diterima', 1, '2026-07-01 08:00:00');

-- Payments
INSERT INTO payments (order_id, amount, method, status, paid_at) VALUES
(1, 24500.00, 'cash', 'paid', '2026-06-28 16:00:00'),
(2, 50000.00, 'transfer', 'paid', '2026-06-29 17:00:00'),
(3, 30000.00, 'ewallet', 'paid', '2026-06-28 14:00:00'),
(4, 28000.00, 'cash', 'unpaid', NULL),
(5, 65000.00, 'transfer', 'unpaid', NULL),
(6, 37500.00, 'cash', 'unpaid', NULL),
(7, 49000.00, 'transfer', 'unpaid', NULL),
(8, 30000.00, 'cash', 'unpaid', NULL),
(9, 67500.00, 'ewallet', 'unpaid', NULL),
(10, 60000.00, 'cash', 'unpaid', NULL);
