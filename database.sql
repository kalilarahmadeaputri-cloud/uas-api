CREATE DATABASE IF NOT EXISTS laundry_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE laundry_db;

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_customer_phone (phone)
);

CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    weight DECIMAL(8,2) NULL,
    quantity INT UNSIGNED NULL,
    notes TEXT NULL,
    total_price DECIMAL(12,2) NOT NULL,
    status ENUM('diterima','dicuci','dikeringkan','disetrika','siap','diambil','dibatalkan') NOT NULL DEFAULT 'diterima',
    ai_suggestion TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_orders_service FOREIGN KEY (service_id) REFERENCES services(id)
);

INSERT INTO services (name, unit, price) VALUES
('Cuci Kiloan', 'kg', 7000),
('Setrika Saja', 'kg', 5000),
('Cuci Setrika', 'kg', 10000),
('Cuci Sepatu', 'pasang', 25000);

INSERT INTO customers (name, phone, address) VALUES
('Pelanggan Umum', '080000000000', 'Walk-in');
