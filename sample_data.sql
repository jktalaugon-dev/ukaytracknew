-- Optional demo data. Import AFTER you have created the owner account (first login).
USE ukaytrack;
INSERT INTO bales (bale_code, source_name, purchase_date, total_cost) VALUES
('B-0001', 'Sample shipment', CURDATE(), 3500.00);
SET @bale = LAST_INSERT_ID();
SET @uid = (SELECT MIN(user_id) FROM users);

-- Pieces that came in the bale, per category.
INSERT INTO bale_contents (bale_id, category_id, pieces)
SELECT @bale, c.category_id, v.pieces FROM (
  SELECT 'Jeans' cat, 40 pieces UNION ALL
  SELECT 'Tops', 100 UNION ALL
  SELECT 'Dresses', 20 UNION ALL
  SELECT 'Jackets', 12 UNION ALL
  SELECT 'Bags', 15 UNION ALL
  SELECT 'Bottoms', 25 UNION ALL
  SELECT 'Shoes', 10
) v JOIN categories c ON c.category_name = v.cat;

-- Racks already made from the bale (the rest of the pieces are still left to put on racks).
INSERT INTO racks (category_id, bale_id, rack_code, rack_name, price_per_piece, quantity, initial_quantity, status)
SELECT c.category_id, @bale, v.code, v.name, v.price, v.qty, v.qty, 'active'
FROM (
  SELECT 'Jeans' cat, 'R-01' code, 'Denim jeans, mixed sizes' name, 150 price, 24 qty UNION ALL
  SELECT 'Tops', 'R-02', 'Plain tees', 60, 40 UNION ALL
  SELECT 'Tops', 'R-03', 'Branded tees', 80, 30 UNION ALL
  SELECT 'Dresses', 'R-04', 'Casual dresses', 120, 15 UNION ALL
  SELECT 'Jackets', 'R-05', 'Jackets and windbreakers', 200, 10 UNION ALL
  SELECT 'Bags', 'R-06', 'Tote and sling bags', 100, 12 UNION ALL
  SELECT 'Bottoms', 'R-07', 'Shorts and skirts', 90, 18 UNION ALL
  SELECT 'Shoes', 'R-08', 'Sneakers, mixed sizes', 180, 9
) v JOIN categories c ON c.category_name = v.cat;
INSERT INTO stock_logs (rack_id, user_id, change_type, quantity_change, note, log_date)
SELECT rack_id, @uid, 'in', quantity, 'Rack added (sample data)', NOW() FROM racks WHERE bale_id = @bale;
