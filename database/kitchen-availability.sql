ALTER TABLE menu_items
 ADD COLUMN IF NOT EXISTS availability_status ENUM('available','sold_out','temporarily_unavailable') NOT NULL DEFAULT 'available',
 ADD COLUMN IF NOT EXISTS availability_revision INT UNSIGNED NOT NULL DEFAULT 1;
UPDATE menu_items SET availability_status='sold_out' WHERE is_available=0 AND availability_status='available';
