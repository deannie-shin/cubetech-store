-- WARNING: running this file again deletes all TechNest data (use it to reset).
CREATE DATABASE IF NOT EXISTS technest CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE technest;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE          -- duplicates blocked, ignoring case
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL,
    price_centavos INT UNSIGNED NOT NULL,      -- 85.50 pesos is saved as 8550
    stock INT UNSIGNED NOT NULL DEFAULT 0,     -- cannot go below zero
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    customer_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    contact_number VARCHAR(30) NOT NULL,
    address VARCHAR(500) NOT NULL,
    payment_method ENUM('Cash on Delivery','E-Wallet','Bank Transfer') NOT NULL,
    notes VARCHAR(500) NULL,
    total_centavos BIGINT UNSIGNED NOT NULL,
    status ENUM('Pending','Confirmed','Preparing','Shipped','Completed','Cancelled')
        NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,        -- snapshot
    unit_price_centavos INT UNSIGNED NOT NULL, -- snapshot
    quantity INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)  -- blocks deleting ordered products
);
