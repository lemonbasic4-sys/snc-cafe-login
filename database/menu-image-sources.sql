CREATE TABLE IF NOT EXISTS menu_item_image_sources (
    menu_item_id INT UNSIGNED NOT NULL PRIMARY KEY,
    mime_type VARCHAR(32) NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    crop_state VARCHAR(512) NOT NULL DEFAULT '{"zoom":100,"panX":0,"panY":0}',
    CONSTRAINT fk_menu_image_source_item FOREIGN KEY (menu_item_id)
        REFERENCES menu_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
