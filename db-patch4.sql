-- ============================================================
--  db-patch4.sql  –  Run ONCE in phpMyAdmin
--  Adds: weights column, price_per_weight, stock column
-- ============================================================
USE cake_shop;

-- 1. Add weights column (comma-separated: "250g,500g,1kg")
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS weights VARCHAR(200) DEFAULT '500g,1kg' AFTER description;

-- 2. Add price_per_weight (JSON: {"500g":450,"1kg":800})
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS price_per_weight TEXT DEFAULT NULL AFTER weights;

-- 3. Add stock column
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS stock INT DEFAULT 20 AFTER price_per_weight;

-- 4. Set default weights and price_per_weight for all existing products
UPDATE products SET
    weights         = '250g,500g,1kg',
    price_per_weight = CONCAT(
        '{"250g":', ROUND(price * 0.6), ',',
        '"500g":', ROUND(price), ',',
        '"1kg":', ROUND(price * 1.8), '}'
    ),
    stock = 15
WHERE weights IS NULL OR weights = '';

-- 5. Add weight column to order_items to store selected weight
ALTER TABLE order_items
    ADD COLUMN IF NOT EXISTS weight VARCHAR(20) DEFAULT '500g' AFTER name;

-- Verify changes
SELECT id, name, price, weights, stock FROM products LIMIT 5;
