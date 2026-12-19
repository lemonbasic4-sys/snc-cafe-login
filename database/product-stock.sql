ALTER TABLE inventory_ingredients
  ADD COLUMN IF NOT EXISTS product_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS product_size VARCHAR(6) NOT NULL DEFAULT '';
CREATE UNIQUE INDEX IF NOT EXISTS uq_product_size ON inventory_ingredients(product_id,product_size);

-- Finished products use the existing movement ledger, separate from recipe ingredients.
INSERT INTO inventory_ingredients (product_id,product_size,name,base_unit)
SELECT m.id,s.size_name,LEFT(CONCAT('[POS ',m.id,' ',s.size_name,'] ',m.name),120),'pcs'
FROM menu_items m
CROSS JOIN (SELECT '' size_name UNION ALL SELECT 'Small' UNION ALL SELECT 'Medium' UNION ALL SELECT 'Large') s
LEFT JOIN inventory_ingredients i ON i.product_id=m.id AND i.product_size=s.size_name
WHERE i.id IS NULL AND (s.size_name<>'') = (m.medium_price IS NOT NULL AND m.large_price IS NOT NULL);
