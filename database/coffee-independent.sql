-- Preserve existing private balances, recipes, and history. Legacy source links
-- remain historical metadata; independent coffee operations never use them.
ALTER TABLE coffee_inventory_allocations MODIFY source_ingredient_id INT UNSIGNED NULL;
ALTER TABLE coffee_inventory_allocations ADD COLUMN IF NOT EXISTS ingredient_name VARCHAR(120) NULL;
UPDATE coffee_inventory_allocations a JOIN inventory_ingredients s ON s.id=a.source_ingredient_id
SET a.ingredient_name=s.name WHERE a.ingredient_name IS NULL;
ALTER TABLE coffee_inventory_allocations MODIFY ingredient_name VARCHAR(120) NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_coffee_ingredient_name ON coffee_inventory_allocations(menu_item_id,ingredient_name);
