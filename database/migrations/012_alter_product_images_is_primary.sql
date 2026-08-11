ALTER TABLE product_images
    ADD COLUMN is_primary TINYINT(1) NOT NULL DEFAULT 0 AFTER sort_order;
