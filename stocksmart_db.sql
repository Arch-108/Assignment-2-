-- StockSmart Database Schema
-- ICT312 Assignment 2 – Sonam Gyeltshen (987903)

CREATE DATABASE IF NOT EXISTS stocksmart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stocksmart_db;

CREATE TABLE IF NOT EXISTS users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(100) NOT NULL,
    role       ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suppliers (
    supplier_id  INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100),
    phone        VARCHAR(30),
    email        VARCHAR(100),
    address      TEXT,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id    INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    category      VARCHAR(50)   NOT NULL,
    quantity      INT           NOT NULL DEFAULT 0,
    unit_price    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    reorder_level INT           NOT NULL DEFAULT 10,
    supplier_id   INT,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id    INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    status      ENUM('Pending','Approved','Received') NOT NULL DEFAULT 'Pending',
    total_cost  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    item_id    INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    product_id INT NOT NULL,
    quantity   INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_item_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_item_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Seed: admin (Admin@1234) and staff (Staff@1234)
INSERT INTO users (username, password, full_name, role) VALUES
('admin',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('staff1', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith',    'staff');

INSERT INTO suppliers (company_name, contact_name, phone, email, address) VALUES
('TechSupply Co.',   'Alice Wong',    '0412 000 001', 'alice@techsupply.com',  '12 George St, Sydney NSW 2000'),
('Office Essentials','Bob Lee',       '0412 000 002', 'bob@officeess.com',     '45 Pitt St, Melbourne VIC 3000'),
('Global Parts Ltd', 'Carol Nguyen',  '0412 000 003', 'carol@globalparts.com', '8 King St, Brisbane QLD 4000');

INSERT INTO products (name, category, quantity, unit_price, reorder_level, supplier_id) VALUES
('Wireless Keyboard',    'Electronics', 25,  49.99, 10, 1),
('USB-C Hub',            'Electronics',  8,  79.99, 15, 1),
('A4 Copy Paper (500)',  'Stationery',  60,   8.50, 20, 2),
('Ballpoint Pens (Box)', 'Stationery',  45,   6.99, 15, 2),
('HDMI Cable 2m',        'Electronics',  4,  19.99, 10, 1),
('Stapler',              'Office',      30,  12.50,  8, 2),
('Network Switch 8-Port','Networking',   6, 149.00,  5, 3),
('Cat6 Ethernet Cable',  'Networking', 100,   9.99, 30, 3);

INSERT INTO orders (supplier_id, status, total_cost) VALUES
(1, 'Received', 399.92),
(2, 'Approved',  76.44),
(3, 'Pending',  298.00);

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 5, 49.99),
(1, 2, 2, 79.99),
(2, 3, 6,  8.50),
(2, 4, 3,  6.98),
(3, 7, 2, 149.00);
