-- ============================================================
--  Homemade Cakes Ordering System - Database Setup
--  Run this file once to initialize the database
-- ============================================================

CREATE DATABASE IF NOT EXISTS cake_ordering;
USE cake_ordering;

-- ---------------------------------------------------------------
-- Table: products  (the cake catalog)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)   NOT NULL,
    description TEXT,
    price       DECIMAL(10,2)  NOT NULL,
    category    VARCHAR(50)    DEFAULT 'Cake',
    emoji       VARCHAR(10)    DEFAULT '🎂',
    color       VARCHAR(20)    DEFAULT '#C8956C',
    stock       INT            DEFAULT 20,
    created_at  TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------
-- Table: orders  (one row per placed order)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    user_name            VARCHAR(100)  NOT NULL,
    user_email           VARCHAR(150)  NOT NULL,
    user_phone           VARCHAR(15)   NOT NULL,
    user_address         TEXT          NOT NULL,
    total_amount         DECIMAL(10,2) NOT NULL,
    payment_status       ENUM('pending','paid','failed') DEFAULT 'pending',
    razorpay_order_id    VARCHAR(100),
    razorpay_payment_id  VARCHAR(100),
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------
-- Table: order_items  (line items belonging to each order)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT            NOT NULL,
    product_id  INT            NOT NULL,
    name        VARCHAR(100)   NOT NULL,
    quantity    INT            NOT NULL,
    price       DECIMAL(10,2)  NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------
-- Sample product data (6 cakes)
-- ---------------------------------------------------------------
INSERT INTO products (name, description, price, category, emoji, color) VALUES
('Classic Chocolate Fudge',
 'Rich, moist layers of dark chocolate sponge filled with velvety fudge cream and finished with a glossy ganache drizzle.',
 599.00, 'Cake', '🍫', '#6B3A2A'),

('Strawberry Dream',
 'Light vanilla sponge layered with fresh strawberry compote and whipped cream, decorated with whole berries on top.',
 549.00, 'Cake', '🍓', '#E8537A'),

('Butter Scotch Delight',
 'Golden butterscotch sponge with caramel sauce, crunchy praline bits, and smooth butterscotch frosting.',
 579.00, 'Cake', '🍯', '#D4880C'),

('Red Velvet Royale',
 'Classic red velvet layers with a hint of cocoa, generously frosted with silky cream-cheese icing and red crumbs.',
 649.00, 'Cake', '❤️', '#C0392B'),

('Mango Bliss',
 'Seasonal Alphonso mango pulp folded into light cream cheese frosting, sandwiched between soft vanilla sponge.',
 529.00, 'Cake', '🥭', '#F39C12'),

('Blueberry Cheesecake',
 'No-bake NY-style cheesecake on a buttery biscuit base, topped with fresh blueberry compote. Chilled to perfection.',
 699.00, 'Cheesecake', '🫐', '#7D3C98');
