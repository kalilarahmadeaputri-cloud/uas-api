CREATE DATABASE IF NOT EXISTS laundry_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE laundry_db;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    address VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    weight DECIMAL(8,2) NOT NULL,
    package ENUM('reguler','kilat') NOT NULL DEFAULT 'reguler',
    notes TEXT NULL,
    category ENUM('biasa','noda','rawan_luntur') NOT NULL DEFAULT 'biasa',
    ai_suggestion TEXT NULL,
    status ENUM('diterima','dicuci','disetrika','siap','diambil','batal') NOT NULL DEFAULT 'diterima',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE INDEX idx_orders_queue ON orders(status, package, created_at);

-- Semua akun demo memakai kata sandi: laundry123
INSERT INTO users (username, password_hash, name) VALUES
('karyawan1', '$2y$12$F7VVjYvlOvAkfQrkpXO2pOXklX.hAfXnJTdmEw3RSJ4oeZLngPiTe', 'Karyawan 1'),
('karyawan2', '$2y$12$F7VVjYvlOvAkfQrkpXO2pOXklX.hAfXnJTdmEw3RSJ4oeZLngPiTe', 'Karyawan 2'),
('karyawan3', '$2y$12$F7VVjYvlOvAkfQrkpXO2pOXklX.hAfXnJTdmEw3RSJ4oeZLngPiTe', 'Karyawan 3'),
('karyawan4', '$2y$12$F7VVjYvlOvAkfQrkpXO2pOXklX.hAfXnJTdmEw3RSJ4oeZLngPiTe', 'Karyawan 4');
