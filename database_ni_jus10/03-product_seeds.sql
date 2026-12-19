-- SNC 2018 Cafe & Resto printed menu.
-- Items without a listed price start at zero and temporarily unavailable.
-- Existing menu items keep their current prices and availability on re-import.
USE `snc_cafe_db`;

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
  ('Matcha series'),
  ('Soda')
ON DUPLICATE KEY UPDATE `name` = `menu_categories`.`name`;

INSERT INTO `menu_items` (`name`, `category`, `price`, `is_available`, `availability_status`) VALUES
-- Starters
  ('Overload Nachos', 'Starters', 159.00, 1, 'available'),
  ('Crispy Mojos Chips', 'Starters', 129.00, 1, 'available'),
  ('Buffalo Mojos', 'Starters', 139.00, 1, 'available'),
  ('Chicken Onion Rings', 'Starters', 119.00, 1, 'available'),
-- Mini Pizza
  ('Ham & Cheese', 'Mini Pizza', 89.00, 1, 'available'),
  ('Hawaiian', 'Mini Pizza', 99.00, 1, 'available'),
  ('Creamy Spinach', 'Mini Pizza', 0.00, 0, 'available'),
-- Waffle Bites
  ('Oreo Chocolate', 'Waffle Bites', 79.00, 1, 'available'),
  ('Banana', 'Waffle Bites', 79.00, 1, 'available'),
  ('Ube', 'Waffle Bites', 89.00, 1, 'available'),
  ('Strawberry', 'Waffle Bites', 89.00, 1, 'available'),
-- Platter
  ('Krispy Kare - Kare', 'Platter', 389.00, 1, 'available'),
  ('Creamy Beef Mushroom (Platter)', 'Platter', 449.00, 1, 'available'),
  ('Pork BBQ (Platter)', 'Platter', 289.00, 1, 'available'),
  ('Sizzling Sisig (Platter)', 'Platter', 259.00, 1, 'available'),
  ('Bagnet', 'Platter', 239.00, 1, 'available'),
-- Soup
  ('Sinigang na Inihaw na Liempo', 'Soup', 0.00, 0, 'available'),
  ('Tinolang Manok sa Kamyas', 'Soup', 0.00, 0, 'available'),
-- Pasta
  ('Tuna Pesto', 'Pasta', 139.00, 1, 'available'),
  ('Creamy Carbonara', 'Pasta', 129.00, 1, 'available'),
-- Silog Meals
  ('Chicsilog', 'Silog Meals', 139.00, 1, 'available'),
  ('Hungsilog', 'Silog Meals', 119.00, 1, 'available'),
  ('Spamsilog', 'Silog Meals', 99.00, 1, 'available'),
  ('Bagnetsilog', 'Silog Meals', 139.00, 1, 'available'),
  ('Porkchopsilog', 'Silog Meals', 149.00, 1, 'available'),
  ('Bangsilog', 'Silog Meals', 129.00, 1, 'available'),
-- Rice Meals
  ('Creamy Beef Mushroom (Rice Meal)', 'Rice Meals', 249.00, 1, 'available'),
  ('Crispy Kare - Kare', 'Rice Meals', 239.00, 1, 'available'),
  ('Pork BBQ (Rice Meal)', 'Rice Meals', 99.00, 1, 'available'),
  ('Chicken Poppers', 'Rice Meals', 109.00, 1, 'available'),
  ('Inihaw na Liempo', 'Rice Meals', 159.00, 1, 'available'),
  ('Salisbury Steak', 'Rice Meals', 149.00, 1, 'available'),
  ('Chicken Inasal', 'Rice Meals', 149.00, 1, 'available'),
  ('Sizzling Sisig (Rice Meal)', 'Rice Meals', 139.00, 1, 'available'),
-- Non-coffee Beverages
  ('Milky Oreo', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Milky Strawberry', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Milky Blueberry', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Milky Coconut', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Milky Mango', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Chocolate', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Milky Pineapple', 'Non-coffee Beverages', 109.00, 1, 'available'),
  ('Ube Dreamy', 'Non-coffee Beverages', 99.00, 1, 'available'),
  ('Milky Banana', 'Non-coffee Beverages', 139.00, 1, 'available'),
-- Espresso
  ('Hazelnut', 'Non-coffee Beverages', 129.00, 1, 'available'),
  ('Caramel Macchiato', 'Non-coffee Beverages', 139.00, 1, 'available'),
  ('French Vanilla', 'Non-coffee Beverages', 129.00, 1, 'available'),
  ('Spanish Latte', 'Non-coffee Beverages', 129.00, 1, 'available'),
  ('Mocha', 'Non-coffee Beverages', 139.00, 1, 'available'),
  ('Americano', 'Non-coffee Beverages', 99.00, 1, 'available'),
  ('Coconut Latte', 'Non-coffee Beverages', 129.00, 1, 'available'),
  ('Ube Dreamy Latte', 'Non-coffee Beverages', 139.00, 1, 'available'),
  ('Biscoff Latte', 'Non-coffee Beverages', 169.00, 1, 'available'),
-- Matcha series (wala original price)
  ('Matcha Latte', 'Matcha series', 150.00, 1, 'available'),
  ('Biscoff Matcha', 'Matcha series', 169.00, 1, 'available'),
  ('Nutella Matcha', 'Matcha series', 189.00, 1, 'available'),
  ('Oreo Matcha', 'Matcha series', 189.00, 1, 'available'),
  ('Strawberry Matcha', 'Matcha series', 189.00, 1, 'available'),
  ('Dirty Matcha', 'Matcha series', 189.00, 1, 'available'),
  ('Blueberry Matcha', 'Matcha series', 189.00, 1, 'available'),
-- Soda
  ('Blueberry', 'Soda', 59.00, 1, 'available'),
  ('Green Apple', 'Soda', 59.00, 1, 'available'),
  ('Lychee', 'Soda', 59.00, 1, 'available'),
  ('Strawberry', 'Soda', 59.00, 1, 'available')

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
