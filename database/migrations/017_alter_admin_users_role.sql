ALTER TABLE admin_users
    ADD COLUMN role ENUM('super_admin', 'admin', 'estoque', 'vendas') NOT NULL DEFAULT 'admin' AFTER email;

UPDATE admin_users SET role = 'super_admin' ORDER BY id ASC LIMIT 1;
