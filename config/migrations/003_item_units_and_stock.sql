ALTER TABLE menu_items
    ADD COLUMN sale_unit VARCHAR(30) NOT NULL DEFAULT 'piece' AFTER price,
    ADD COLUMN track_stock TINYINT(1) NOT NULL DEFAULT 0 AFTER sale_unit,
    ADD COLUMN stock_qty DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER track_stock,
    ADD COLUMN pack_size INT NOT NULL DEFAULT 1 AFTER stock_qty;

ALTER TABLE supplier_purchases
    ADD COLUMN menu_item_id INT NULL AFTER material_id,
    ADD COLUMN pack_size INT NOT NULL DEFAULT 1 AFTER unit,
    ADD COLUMN total_units DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER pack_size;
