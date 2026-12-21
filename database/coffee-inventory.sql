-- Dedicated coffee balances reuse the ingredient ledger and recipe deductions.
CREATE TABLE IF NOT EXISTS coffee_inventory_products (
 menu_item_id INT UNSIGNED NOT NULL PRIMARY KEY,
 created_by INT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_coffee_menu FOREIGN KEY(menu_item_id) REFERENCES menu_items(id),
 CONSTRAINT fk_coffee_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS coffee_inventory_allocations (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 menu_item_id INT UNSIGNED NOT NULL,
 source_ingredient_id INT UNSIGNED NOT NULL,
 ingredient_id INT UNSIGNED NOT NULL,
 UNIQUE KEY uq_coffee_source(menu_item_id,source_ingredient_id),
 UNIQUE KEY uq_coffee_balance(ingredient_id),
 CONSTRAINT fk_coffee_allocation_product FOREIGN KEY(menu_item_id) REFERENCES coffee_inventory_products(menu_item_id),
 CONSTRAINT fk_coffee_allocation_source FOREIGN KEY(source_ingredient_id) REFERENCES inventory_ingredients(id),
 CONSTRAINT fk_coffee_allocation_balance FOREIGN KEY(ingredient_id) REFERENCES inventory_ingredients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS coffee_inventory_operations (
 request_key CHAR(32) NOT NULL PRIMARY KEY,
 request_hash CHAR(64) NOT NULL,
 actor_id INT UNSIGNED NOT NULL,
 menu_item_id INT UNSIGNED NOT NULL,
 action VARCHAR(20) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_coffee_operation_actor FOREIGN KEY(actor_id) REFERENCES users(id),
 CONSTRAINT fk_coffee_operation_product FOREIGN KEY(menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve existing private balances, recipes, and history. Legacy source links
-- remain historical metadata; independent coffee operations never use them.
ALTER TABLE coffee_inventory_allocations MODIFY source_ingredient_id INT UNSIGNED NULL;
ALTER TABLE coffee_inventory_allocations ADD COLUMN IF NOT EXISTS ingredient_name VARCHAR(120) NULL;
UPDATE coffee_inventory_allocations a JOIN inventory_ingredients s ON s.id=a.source_ingredient_id
SET a.ingredient_name=s.name WHERE a.ingredient_name IS NULL;
ALTER TABLE coffee_inventory_allocations MODIFY ingredient_name VARCHAR(120) NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_coffee_ingredient_name ON coffee_inventory_allocations(menu_item_id,ingredient_name);
