-- Existing recipes remain the default for sizes without an override.
ALTER TABLE menu_items
  ADD COLUMN IF NOT EXISTS small_status ENUM('available','sold_out','temporarily_unavailable') NOT NULL DEFAULT 'available',
  ADD COLUMN IF NOT EXISTS medium_status ENUM('available','sold_out','temporarily_unavailable') NOT NULL DEFAULT 'available',
  ADD COLUMN IF NOT EXISTS large_status ENUM('available','sold_out','temporarily_unavailable') NOT NULL DEFAULT 'available';

ALTER TABLE menu_recipes
  ADD COLUMN IF NOT EXISTS serving_size VARCHAR(6) NOT NULL DEFAULT '',
  DROP PRIMARY KEY, ADD PRIMARY KEY (menu_item_id, serving_size);
ALTER TABLE menu_recipe_ingredients
  ADD COLUMN IF NOT EXISTS serving_size VARCHAR(6) NOT NULL DEFAULT '',
  DROP FOREIGN KEY IF EXISTS fk_recipe_line_recipe,
  DROP PRIMARY KEY, ADD PRIMARY KEY (menu_item_id, serving_size, ingredient_id);
ALTER TABLE menu_recipe_ingredients ADD CONSTRAINT fk_recipe_line_recipe FOREIGN KEY (menu_item_id, serving_size) REFERENCES menu_recipes(menu_item_id, serving_size);
ALTER TABLE order_recipe_usage
  ADD COLUMN IF NOT EXISTS serving_size VARCHAR(6) NOT NULL DEFAULT '',
  DROP PRIMARY KEY, ADD PRIMARY KEY (order_id, menu_item_id, serving_size, ingredient_id);
