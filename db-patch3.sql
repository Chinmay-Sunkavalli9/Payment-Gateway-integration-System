-- ============================================================
--  db-patch3.sql  – Run ONCE in phpMyAdmin
--  Adds image_url column + updates all 20 cake prices & images
-- ============================================================
USE cake_shop;

-- Step 1: Add image_url column (skip if already exists)
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) DEFAULT NULL AFTER color;

-- Step 2: Update all 20 products with realistic Unsplash image URLs
--         and corrected prices (homemade bakery range)

-- Original 6 cakes (adjust IDs if yours differ — check phpMyAdmin)
UPDATE products SET
    price     = 450.00,
    image_url = 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600&q=80'
WHERE name = 'Classic Chocolate Fudge';

UPDATE products SET
    price     = 380.00,
    image_url = 'https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=600&q=80'
WHERE name = 'Strawberry Dream';

UPDATE products SET
    price     = 420.00,
    image_url = 'https://images.unsplash.com/photo-1621303837174-89787a7d4729?w=600&q=80'
WHERE name = 'Butter Scotch Delight';

UPDATE products SET
    price     = 520.00,
    image_url = 'https://images.unsplash.com/photo-1586788680434-30d324b2d46f?w=600&q=80'
WHERE name = 'Red Velvet Royale';

UPDATE products SET
    price     = 400.00,
    image_url = 'https://images.unsplash.com/photo-1571115177098-24ec42ed204d?w=600&q=80'
WHERE name = 'Mango Bliss';

UPDATE products SET
    price     = 550.00,
    image_url = 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=600&q=80'
WHERE name = 'Blueberry Cheesecake';

-- Additional 14 cakes
UPDATE products SET
    price     = 580.00,
    image_url = 'https://images.unsplash.com/photo-1606890737304-57a1ca8a5b62?w=600&q=80'
WHERE name = 'Black Forest Gateau';

UPDATE products SET
    price     = 320.00,
    image_url = 'https://images.unsplash.com/photo-1550617931-e17a7b70dce2?w=600&q=80'
WHERE name = 'Pineapple Pastry';

UPDATE products SET
    price     = 350.00,
    image_url = 'https://images.unsplash.com/photo-1519915028121-7d3463d20b13?w=600&q=80'
WHERE name = 'Lemon Drizzle';

UPDATE products SET
    price     = 460.00,
    image_url = 'https://images.unsplash.com/photo-1621955964441-c173e01c135b?w=600&q=80'
WHERE name = 'Carrot Walnut Cake';

UPDATE products SET
    price     = 490.00,
    image_url = 'https://images.unsplash.com/photo-1602351447937-745cb720612f?w=600&q=80'
WHERE name = 'Oreo Cream Cake';

UPDATE products SET
    price     = 300.00,
    image_url = 'https://images.unsplash.com/photo-1481391319762-47dff72954d9?w=600&q=80'
WHERE name = 'Vanilla Bean Pound';

UPDATE products SET
    price     = 480.00,
    image_url = 'https://images.unsplash.com/photo-1614707267537-b85aaf00c4b7?w=600&q=80'
WHERE name = 'Coffee Walnut Cake';

UPDATE products SET
    price     = 540.00,
    image_url = 'https://images.unsplash.com/photo-1627308595229-7830a5c91f9f?w=600&q=80'
WHERE name = 'Gulab Jamun Cake';

UPDATE products SET
    price     = 410.00,
    image_url = 'https://images.unsplash.com/photo-1587248720327-8eb72564be1e?w=600&q=80'
WHERE name = 'Toffee Banana Cake';

UPDATE products SET
    price     = 520.00,
    image_url = 'https://images.unsplash.com/photo-1612809497536-27d5b1ac0af3?w=600&q=80'
WHERE name = 'Rose Cardamom Cake';

UPDATE products SET
    price     = 650.00,
    image_url = 'https://images.unsplash.com/photo-1563729784474-d77dbb933a9e?w=600&q=80'
WHERE name = 'Choco Hazelnut Drip';

UPDATE products SET
    price     = 580.00,
    image_url = 'https://images.unsplash.com/photo-1565661959373-bb7e38b14d1b?w=600&q=80'
WHERE name = 'Pistachio Cake';

UPDATE products SET
    price     = 720.00,
    image_url = 'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?w=600&q=80'
WHERE name = 'Tiramisu Cake';

UPDATE products SET
    price     = 530.00,
    image_url = 'https://images.unsplash.com/photo-1559620192-032c4bc4674e?w=600&q=80'
WHERE name = 'Coconut Raffaello';
