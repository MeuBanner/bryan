CREATE TABLE IF NOT EXISTS payment_gateway_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gateway VARCHAR(40) NOT NULL COMMENT 'mercadopago, pix_manual, etc',
    environment ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
    access_token_encrypted LONGTEXT NULL,
    public_key VARCHAR(255) NULL,
    extra JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payment_gateway_settings_gateway (gateway)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
