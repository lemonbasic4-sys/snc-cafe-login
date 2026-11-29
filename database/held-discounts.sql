ALTER TABLE discount_requests ADD COLUMN IF NOT EXISTS held_status ENUM('held','completed','dismissed') NOT NULL DEFAULT 'held';
ALTER TABLE discount_requests MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending';
UPDATE discount_requests SET held_status='completed' WHERE used_order_id IS NOT NULL AND held_status='held';
CREATE INDEX IF NOT EXISTS idx_discount_held ON discount_requests(requester_id,held_status,id);
