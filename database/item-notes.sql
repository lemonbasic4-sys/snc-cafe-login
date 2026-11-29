-- Existing installations: apply before deploying the item-notes code.
ALTER TABLE order_items ADD COLUMN IF NOT EXISTS notes VARCHAR(240) NOT NULL DEFAULT '' AFTER item_name;
