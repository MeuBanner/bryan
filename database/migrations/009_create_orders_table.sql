CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(150) NULL,
    customer_whatsapp VARCHAR(30) NULL,
    customer_email VARCHAR(190) NULL,
    customer_note TEXT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    coupon_id INT UNSIGNED NULL,
    shipping_method VARCHAR(60) NULL,
    shipping_address JSON NULL,
    status ENUM('pending', 'in_whatsapp', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    checkout_mode VARCHAR(40) NOT NULL DEFAULT 'whatsapp',

    -- Campos preparados para pagamento online (Pix / Mercado Pago / outros gateways futuros)
    payment_method VARCHAR(40) NULL,
    payment_status ENUM('pending', 'awaiting_payment', 'paid', 'expired', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
    payment_id VARCHAR(100) NULL,
    payment_transaction_id VARCHAR(100) NULL,
    payment_qr_code LONGTEXT NULL,
    payment_qr_code_text LONGTEXT NULL,
    payment_expires_at DATETIME NULL,
    paid_at DATETIME NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_number (order_number),
    KEY idx_orders_status (status),
    KEY idx_orders_payment_status (payment_status),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name_snapshot VARCHAR(190) NOT NULL,
    price_snapshot DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    subtotal DECIMAL(10,2) NOT NULL,
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
