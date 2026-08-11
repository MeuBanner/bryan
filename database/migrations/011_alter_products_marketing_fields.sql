ALTER TABLE products
    ADD COLUMN short_description VARCHAR(255) NULL AFTER description,
    ADD COLUMN internal_code VARCHAR(60) NULL AFTER sku,
    ADD COLUMN brand VARCHAR(100) NULL AFTER internal_code,
    ADD COLUMN model VARCHAR(100) NULL AFTER brand,
    ADD COLUMN material VARCHAR(100) NULL AFTER model,
    ADD COLUMN min_stock INT NOT NULL DEFAULT 0 AFTER stock_quantity,
    ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN is_offer TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured,
    ADD COLUMN offer_starts_at DATETIME NULL AFTER is_offer,
    ADD COLUMN offer_ends_at DATETIME NULL AFTER offer_starts_at,
    ADD COLUMN sales_count INT NOT NULL DEFAULT 0 AFTER offer_ends_at;
