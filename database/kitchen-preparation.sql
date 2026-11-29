ALTER TABLE orders
 ADD COLUMN IF NOT EXISTS preparation_started_at DATETIME NULL,
 ADD COLUMN IF NOT EXISTS preparation_ready_at DATETIME NULL;
ALTER TABLE order_items
 ADD COLUMN IF NOT EXISTS prepared_quantity INT UNSIGNED NOT NULL DEFAULT 0;
-- Existing finished tickets already have all their items prepared.
UPDATE order_items i JOIN orders o ON o.id=i.order_id
 SET i.prepared_quantity=i.quantity
 WHERE o.kitchen_status IN ('ready','completed');
-- Historical preparation timestamps remain unknown; do not invent start times.
