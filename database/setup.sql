-- Import this file once in phpMyAdmin. It does NOT modify the old "shop" database.
CREATE DATABASE IF NOT EXISTS circuit_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE circuit_shop;
CREATE TABLE IF NOT EXISTS items (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 details TEXT NOT NULL,
 price DECIMAL(10,2) NOT NULL,
 category VARCHAR(60) NOT NULL,
 image_url VARCHAR(255) NOT NULL,
 stock INT UNSIGNED NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_catalog (active, category)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reference CHAR(16) NOT NULL UNIQUE,
 customer_name VARCHAR(120) NOT NULL,
 customer_email VARCHAR(254) NOT NULL,
 customer_address VARCHAR(500) NOT NULL,
 customer_message VARCHAR(1000) NOT NULL DEFAULT '',
 total DECIMAL(12,2) NOT NULL,
 status ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL,
 item_id INT UNSIGNED NOT NULL,
 item_name VARCHAR(120) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 FOREIGN KEY (order_id) REFERENCES orders(id),
 FOREIGN KEY (item_id) REFERENCES items(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admins (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
-- Seed only an empty catalog: repeated setup never changes existing stock or prices.
INSERT INTO items (name,details,price,category,image_url,stock)
SELECT seed.name,seed.details,seed.price,seed.category,seed.image_url,seed.stock
FROM (
 SELECT 'Laptop' AS name,'High-performance laptop with 16GB RAM and 512GB SSD.' AS details,999.99 AS price,'Laptops' AS category,'images/product1.webp' AS image_url,12 AS stock
 UNION ALL SELECT 'Smartphone','Latest model with 5G support and 128GB storage.',699.99,'Phones','images/product2.jpeg',18
 UNION ALL SELECT 'Headphones','Wireless noise-cancelling headphones with 20-hour battery life.',199.99,'Audio','images/product3.jpeg',24
 UNION ALL SELECT 'Smartwatch','Smartwatch with heart rate monitoring and GPS tracking.',149.99,'Wearables','images/product4.jpg',16
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM items);
