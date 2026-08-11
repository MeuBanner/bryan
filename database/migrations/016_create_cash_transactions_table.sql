CREATE TABLE IF NOT EXISTS cash_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('entrada', 'saida') NOT NULL,
    category VARCHAR(60) NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_date DATE NOT NULL,
    payment_method VARCHAR(60) NULL,
    status ENUM('pending', 'confirmed') NOT NULL DEFAULT 'confirmed',
    note VARCHAR(255) NULL,
    order_id INT UNSIGNED NULL,
    admin_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cash_transactions_date (transaction_date),
    CONSTRAINT fk_cash_transactions_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL,
    CONSTRAINT fk_cash_transactions_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
