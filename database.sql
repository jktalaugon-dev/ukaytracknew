-- UkayTrack database. Import this file in phpMyAdmin (Import tab).
CREATE DATABASE IF NOT EXISTS ukaytrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ukaytrack;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','cashier') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bales (
  bale_id INT AUTO_INCREMENT PRIMARY KEY,
  bale_code VARCHAR(30) NOT NULL UNIQUE,
  source_name VARCHAR(100) NOT NULL DEFAULT '',
  purchase_date DATE NOT NULL,
  total_cost DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- How many pieces of each category came in the bale.
CREATE TABLE IF NOT EXISTS bale_contents (
  bale_id INT NOT NULL,
  category_id INT NOT NULL,
  pieces INT NOT NULL DEFAULT 0,
  PRIMARY KEY (bale_id, category_id),
  CONSTRAINT fk_contents_bale FOREIGN KEY (bale_id) REFERENCES bales(bale_id),
  CONSTRAINT fk_contents_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS racks (
  rack_id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  bale_id INT NULL,
  rack_code VARCHAR(30) NOT NULL UNIQUE,
  rack_name VARCHAR(100) NOT NULL,
  price_per_piece DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  initial_quantity INT NOT NULL DEFAULT 0,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  INDEX idx_racks_status (status),
  INDEX idx_racks_category (category_id),
  INDEX idx_racks_bale (bale_id),
  CONSTRAINT fk_racks_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
  CONSTRAINT fk_racks_bale FOREIGN KEY (bale_id) REFERENCES bales(bale_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
  sale_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  receipt_no VARCHAR(20) NOT NULL UNIQUE,
  sale_date DATETIME NOT NULL,
  subtotal_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount_label VARCHAR(30) NOT NULL DEFAULT '',
  total_amount DECIMAL(10,2) NOT NULL,
  amount_paid DECIMAL(10,2) NOT NULL,
  change_amount DECIMAL(10,2) NOT NULL,
  INDEX idx_sales_date (sale_date),
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sale_items (
  sale_item_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  rack_id INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  subtotal DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_items_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id),
  CONSTRAINT fk_items_rack FOREIGN KEY (rack_id) REFERENCES racks(rack_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refunds (
  refund_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  user_id INT NOT NULL,
  refund_date DATETIME NOT NULL,
  total_refund DECIMAL(10,2) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  INDEX idx_refunds_date (refund_date),
  INDEX idx_refunds_sale (sale_id),
  CONSTRAINT fk_refunds_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id),
  CONSTRAINT fk_refunds_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refund_items (
  refund_item_id INT AUTO_INCREMENT PRIMARY KEY,
  refund_id INT NOT NULL,
  sale_item_id INT NOT NULL,
  rack_id INT NOT NULL,
  quantity INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  restocked TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_refund_items_sale_item (sale_item_id),
  CONSTRAINT fk_refund_items_refund FOREIGN KEY (refund_id) REFERENCES refunds(refund_id),
  CONSTRAINT fk_refund_items_sale_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(sale_item_id),
  CONSTRAINT fk_refund_items_rack FOREIGN KEY (rack_id) REFERENCES racks(rack_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  rack_id INT NOT NULL,
  user_id INT NOT NULL,
  change_type ENUM('in','out','adjust') NOT NULL,
  quantity_change INT NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  log_date DATETIME NOT NULL,
  INDEX idx_logs_date (log_date),
  CONSTRAINT fk_logs_rack FOREIGN KEY (rack_id) REFERENCES racks(rack_id),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (category_name) VALUES
('Tops'),('Bottoms'),('Jeans'),('Dresses'),('Jackets'),('Shoes'),('Bags'),('Accessories');
