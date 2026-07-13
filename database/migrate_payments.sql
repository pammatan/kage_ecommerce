-- Payment system migration
USE kage_ecommerce;

ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method ENUM('promptpay', 'bank_transfer', 'cod', 'card') DEFAULT 'promptpay';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'awaiting_confirmation', 'paid', 'failed') DEFAULT 'pending';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_ref VARCHAR(50) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_slip VARCHAR(255) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS paid_at TIMESTAMP NULL DEFAULT NULL;
