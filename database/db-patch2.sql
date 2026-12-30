-- db-patch2.sql  – Run this ONCE to fix the orders-not-showing bug
-- Adds user_id column to orders so we can fetch by logged-in user correctly
USE cake_ordering;

ALTER TABLE orders
    ADD COLUMN user_id INT DEFAULT NULL AFTER id,
    ADD INDEX idx_user_id (user_id);
