-- Only for a database you already imported from the previous version (keeps your data).
-- Import this file in phpMyAdmin. XAMPP uses MariaDB, which supports IF NOT EXISTS here.
USE ukaytrack;

ALTER TABLE sales ADD COLUMN IF NOT EXISTS subtotal_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER sale_date;
ALTER TABLE sales ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal_amount;
ALTER TABLE sales ADD COLUMN IF NOT EXISTS discount_label VARCHAR(30) NOT NULL DEFAULT '' AFTER discount_amount;
UPDATE sales SET subtotal_amount = total_amount WHERE subtotal_amount = 0;

ALTER TABLE racks ADD COLUMN IF NOT EXISTS initial_quantity INT NOT NULL DEFAULT 0 AFTER quantity;
UPDATE racks SET initial_quantity = quantity + COALESCE((SELECT SUM(si.quantity) FROM sale_items si WHERE si.rack_id = racks.rack_id), 0) WHERE initial_quantity = 0;

CREATE TABLE IF NOT EXISTS bale_contents (
  bale_id INT NOT NULL,
  category_id INT NOT NULL,
  pieces INT NOT NULL DEFAULT 0,
  PRIMARY KEY (bale_id, category_id),
  CONSTRAINT fk_contents_bale FOREIGN KEY (bale_id) REFERENCES bales(bale_id),
  CONSTRAINT fk_contents_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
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
