CREATE TABLE IF NOT EXISTS shared_stock_products (
  menu_item_id INT UNSIGNED NOT NULL PRIMARY KEY,
  ingredient_id INT UNSIGNED NOT NULL UNIQUE,
  revision INT UNSIGNED NOT NULL DEFAULT 0,
  request_key CHAR(32) NULL,
  request_hash CHAR(64) NULL,
  actor_id INT UNSIGNED NULL,
  CONSTRAINT fk_shared_stock_menu FOREIGN KEY(menu_item_id) REFERENCES menu_items(id),
  CONSTRAINT fk_shared_stock_ingredient FOREIGN KEY(ingredient_id) REFERENCES inventory_ingredients(id),
  CONSTRAINT fk_shared_stock_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
