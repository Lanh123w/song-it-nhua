ALTER TABLE products ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) NULL;
ALTER TABLE order_details ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) NULL;
CREATE TABLE IF NOT EXISTS commission_receipts (
    order_id INT UNSIGNED PRIMARY KEY,
    amount DECIMAL(15,0) NOT NULL,
    received_by INT UNSIGNED NOT NULL,
    received_at DATETIME NOT NULL
);

UPDATE products
SET commission_rate = 5 + MOD(CRC32(CONCAT('eco48291:', id)), 11)
WHERE commission_rate IS NULL;

UPDATE order_details d
LEFT JOIN products p ON p.id = d.product_id
SET d.commission_rate = COALESCE(p.commission_rate, 10)
WHERE d.commission_rate IS NULL;
