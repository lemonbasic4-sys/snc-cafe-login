-- SNC 2018 Cafe & Resto printed menu.
-- Items without a listed price start at zero and temporarily unavailable.
-- Existing menu items keep their current prices and availability on re-import.
USE `snc-sample-jus10`;

START TRANSACTION;

INSERT INTO `menu_categories` (`name`) VALUES
  ('Starters'),
  ('Mini Pizza'),
  ('Waffle Bites'),
  ('Platter'),
  ('Soup'),
  ('Pasta'),
  ('Silog Meals'),
  ('Rice Meals'),
  ('Non-coffee Beverages'),
  ('Coffee Beverages'),
  ('Espresso'),
  ('Matcha series')
ON DUPLICATE KEY UPDATE `name` = `menu_categories`.`name`;

INSERT INTO `menu_items` (`name`, `category`, `price`, `is_available`, `availability_status`) VALUES
  ('Overload Nachos', 'Starters', 159.00, 1, 'available'),
  ('Crispy Mojos Chips', 'Starters', 129.00, 1, 'available'),
  ('Buffalo Mojos', 'Starters', 139.00, 1, 'available'),
  ('Chicken Onion Rings', 'Starters', 119.00, 1, 'available'),

  ('Ham & Cheese', 'Mini Pizza', 89.00, 1, 'available'),
  ('Hawaiian', 'Mini Pizza', 99.00, 1, 'available'),
  ('Creamy Spinach', 'Mini Pizza', 0.00, 0, 'temporarily_unavailable'),

  ('Oreo Chocolate', 'Waffle Bites', 79.00, 1, 'available'),
  ('Banana', 'Waffle Bites', 79.00, 1, 'available'),
  ('Ube', 'Waffle Bites', 89.00, 1, 'available'),
  ('Strawberry', 'Waffle Bites', 89.00, 1, 'available'),

  ('Krispy Kare - Kare', 'Platter', 389.00, 1, 'available'),
  ('Creamy Beef Mushroom (Platter)', 'Platter', 449.00, 1, 'available'),
  ('Pork BBQ (Platter)', 'Platter', 289.00, 1, 'available'),
  ('Sizzling Sisig (Platter)', 'Platter', 259.00, 1, 'available'),
  ('Bagnet', 'Platter', 239.00, 1, 'available'),

  ('Sinigang na Inihaw na Liempo', 'Soup', 0.00, 0, 'temporarily_unavailable'),
  ('Tinolang Manok sa Kamyas', 'Soup', 0.00, 0, 'temporarily_unavailable'),

  ('Tuna Pesto', 'Pasta', 139.00, 1, 'available'),
  ('Creamy Carbonara', 'Pasta', 129.00, 1, 'available'),

  ('Chicsilog', 'Silog Meals', 139.00, 1, 'available'),
  ('Hungsilog', 'Silog Meals', 119.00, 1, 'available'),
  ('Spamsilog', 'Silog Meals', 99.00, 1, 'available'),
  ('Bagnetsilog', 'Silog Meals', 139.00, 1, 'available'),
  ('Porkchopsilog', 'Silog Meals', 149.00, 1, 'available'),
  ('Bangsilog', 'Silog Meals', 129.00, 1, 'available'),

  ('Creamy Beef Mushroom (Rice Meal)', 'Rice Meals', 249.00, 1, 'available'),
  ('Crispy Kare - Kare', 'Rice Meals', 239.00, 1, 'available'),
  ('Pork BBQ (Rice Meal)', 'Rice Meals', 99.00, 1, 'available'),
  ('Chicken Poppers', 'Rice Meals', 109.00, 1, 'available'),
  ('Inihaw na Liempo', 'Rice Meals', 159.00, 1, 'available'),
  ('Salisbury Steak', 'Rice Meals', 149.00, 1, 'available'),
  ('Chicken Inasal', 'Rice Meals', 149.00, 1, 'available'),
  ('Sizzling Sisig (Rice Meal)', 'Rice Meals', 139.00, 1, 'available')
ON DUPLICATE KEY UPDATE `name` = `menu_items`.`name`;

-- Sample size prices. The base price is Small.
INSERT INTO menu_items (name, category, price, medium_price, large_price, is_available, availability_status) VALUES
  ('Crinkled Fries', 'Starters', 89.00, 109.00, 129.00, 1, 'available'),
  ('Overload Crinkled Fries', 'Starters', 169.00, 189.00, 209.00, 1, 'available'),
  ('Fries', 'Starters', 69.00, 89.00, 109.00, 1, 'available')
ON DUPLICATE KEY UPDATE name = menu_items.name;

-- Finished products use the existing movement ledger, separate from recipe ingredients.
INSERT INTO inventory_ingredients (product_id,product_size,name,base_unit)
SELECT m.id,s.size_name,LEFT(CONCAT('[POS ',m.id,' ',s.size_name,'] ',m.name),120),'pcs'
FROM menu_items m
CROSS JOIN (SELECT '' size_name UNION ALL SELECT 'Small' UNION ALL SELECT 'Medium' UNION ALL SELECT 'Large') s
LEFT JOIN inventory_ingredients i ON i.product_id=m.id AND i.product_size=s.size_name
WHERE i.id IS NULL AND (s.size_name<>'') = (m.medium_price IS NOT NULL AND m.large_price IS NOT NULL);

COMMIT;

SELECT
  DATABASE() AS seeded_database,
  COUNT(*) AS total_products,
  SUM(`is_available` = 1) AS available_products,
  SUM(`price` = 0) AS products_awaiting_price
FROM `menu_items`;
