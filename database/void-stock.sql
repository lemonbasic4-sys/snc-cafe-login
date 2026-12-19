ALTER TABLE order_items ADD COLUMN IF NOT EXISTS restored_quantity INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE inventory_movements MODIFY movement_type ENUM('opening','delivery','usage','waste','correction_in','correction_out','sale','void_return') NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_inventory_order_movement ON inventory_movements(order_id,ingredient_id,movement_type);
DROP INDEX IF EXISTS uq_inventory_order_ingredient ON inventory_movements;
