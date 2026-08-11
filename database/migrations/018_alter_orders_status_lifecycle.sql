ALTER TABLE orders
    MODIFY COLUMN status ENUM('pending', 'in_whatsapp', 'confirmed', 'awaiting_payment', 'paid', 'shipped', 'completed', 'cancelled')
        NOT NULL DEFAULT 'pending';

UPDATE orders SET status = 'completed' WHERE status = 'confirmed';

ALTER TABLE orders
    MODIFY COLUMN status ENUM('pending', 'in_whatsapp', 'awaiting_payment', 'paid', 'shipped', 'completed', 'cancelled')
        NOT NULL DEFAULT 'pending';
