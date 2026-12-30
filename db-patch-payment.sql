-- ============================================================
--  db-patch-payment.sql
--  Run ONCE in phpMyAdmin on your cake_shop database
--  Adds payment tracking columns without touching existing data
-- ============================================================
USE cake_ordering;

-- 1. Add payment_method column (razorpay / upi / cod / paylater)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'razorpay' AFTER payment_status;

-- 2. Add transaction_id column (stores UPI Txn ID or Razorpay payment ID)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(150) DEFAULT NULL AFTER razorpay_payment_id;

-- 3. Add payment_attempts counter (for retry tracking)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS payment_attempts INT DEFAULT 0 AFTER transaction_id;

-- 4. Add failed_reason column (for logging why payment failed)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS failed_reason VARCHAR(255) DEFAULT NULL AFTER payment_attempts;

-- 5. Backfill payment_method for existing orders based on payment_status
UPDATE orders SET payment_method = 'cod'      WHERE payment_status = 'COD';
UPDATE orders SET payment_method = 'paylater' WHERE payment_status = 'pending' AND razorpay_order_id IS NULL;
UPDATE orders SET payment_method = 'razorpay' WHERE payment_status = 'paid'    AND razorpay_payment_id IS NOT NULL AND razorpay_payment_id NOT LIKE 'UPI%';
UPDATE orders SET payment_method = 'upi'      WHERE razorpay_payment_id LIKE 'UPI_TXN:%';
UPDATE orders SET transaction_id = razorpay_payment_id WHERE razorpay_payment_id LIKE 'UPI_TXN:%';

-- 6. Create payment_logs table for audit trail
CREATE TABLE IF NOT EXISTS payment_logs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    event         VARCHAR(50)   NOT NULL,          -- 'initiated', 'success', 'failed', 'retry'
    method        VARCHAR(20),
    amount        DECIMAL(10,2),
    gateway_ref   VARCHAR(150),                    -- Razorpay order/payment ID
    details       TEXT,                            -- JSON or notes
    ip_address    VARCHAR(45),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_event (event)
);

-- Verify
SELECT 'Database patch applied successfully' AS status;
SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'cake_ordering' AND TABLE_NAME = 'orders'
ORDER BY ORDINAL_POSITION;
