-- ============================================================
--  db-update.sql  –  Run this to ADD new tables to your DB
--  DO NOT run setup.sql again — this only adds new things
-- ============================================================
USE cake_ordering;

-- ── Users table (for OTP login) ──────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100)  NOT NULL,
    phone        VARCHAR(15)   NOT NULL UNIQUE,
    role         ENUM('user','admin') DEFAULT 'user',
    otp          VARCHAR(6)    DEFAULT NULL,
    otp_expires  DATETIME      DEFAULT NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Sample users (OTP will be generated at login time) ───────
INSERT IGNORE INTO users (name, phone, role) VALUES
('Admin User',       '9999999999', 'admin'),
('Chinmay Sunkavalli','9980807897', 'user'),
('Test Customer',    '9876543210', 'user');

-- ── Add more cakes (keeps existing 6, adds 14 more = 20 total)
INSERT INTO products (name, description, price, category, emoji, color) VALUES
('Black Forest Gateau',
 'Classic German-origin cake with layers of chocolate sponge, whipped cream, cherries, and chocolate shavings.',
 749.00, 'Cake', '🍒', '#2C1A1A'),

('Pineapple Pastry',
 'Soft vanilla sponge soaked in pineapple syrup, layered with fresh cream and pineapple chunks.',
 499.00, 'Cake', '🍍', '#D4A017'),

('Lemon Drizzle',
 'Tangy lemon-zest sponge drizzled with a sharp lemon glaze. Light, refreshing, and irresistible.',
 519.00, 'Cake', '🍋', '#F4D03F'),

('Carrot Walnut Cake',
 'Moist spiced carrot cake with crunchy walnuts, topped with a thick cream cheese frosting.',
 589.00, 'Cake', '🥕', '#E67E22'),

('Oreo Cream Cake',
 'Layers of Oreo-cookie crust and rich cream cheese filling, garnished with crushed Oreos on top.',
 629.00, 'Cake', '🍪', '#1C1C1C'),

('Vanilla Bean Pound',
 'Dense, buttery pound cake made with real vanilla bean paste. Perfect with a cup of chai.',
 459.00, 'Cake', '🤍', '#F5F0E8'),

('Coffee Walnut Cake',
 'Espresso-soaked sponge layers with smooth coffee buttercream and caramelised walnuts.',
 619.00, 'Cake', '☕', '#6F4E37'),

('Gulab Jamun Cake',
 'Fusion delight — vanilla sponge soaked in rose syrup with gulab jamun pieces hidden inside.',
 679.00, 'Cake', '🌹', '#C0392B'),

('Toffee Banana Cake',
 'Ripe banana sponge with toffee sauce layers and a salted caramel cream cheese frosting.',
 559.00, 'Cake', '🍌', '#F39C12'),

('Rose Cardamom Cake',
 'Delicate sponge infused with rose water and green cardamom, topped with rose petal buttercream.',
 669.00, 'Cake', '🌸', '#F1948A'),

('Choco Hazelnut Drip',
 'Nutella-filled chocolate layers with hazelnut praline crunch and a dramatic chocolate drip.',
 799.00, 'Cake', '🌰', '#7B3F00'),

('Pistachio Cake',
 'Ground pistachio sponge with cardamom cream and a pistachio crumble. Nutty, rich, and unique.',
 719.00, 'Cake', '🟢', '#27AE60'),

('Tiramisu Cake',
 'Italian classic reimagined as a layered cake — espresso-dipped ladyfingers, mascarpone cream, cocoa dust.',
 849.00, 'Cake', '🇮🇹', '#8D6E63'),

('Coconut Raffaello',
 'Coconut-cream sponge with white chocolate ganache and toasted coconut flakes. Tropical and indulgent.',
 689.00, 'Cake', '🥥', '#FAF9F6');
