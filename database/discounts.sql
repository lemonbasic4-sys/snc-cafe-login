CREATE TABLE IF NOT EXISTS discount_presets (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 discount_type ENUM('percent','fixed') NOT NULL,
 discount_value DECIMAL(10,2) NOT NULL,
 requires_approval TINYINT(1) NOT NULL DEFAULT 0,
 reason_required TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 UNIQUE KEY uq_discount_name(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS discount_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 requester_id INT UNSIGNED NULL, requester_name VARCHAR(120) NOT NULL,
 preset_id INT UNSIGNED NULL, preset_revision INT UNSIGNED NULL,
 discount_name VARCHAR(80) NOT NULL, discount_type ENUM('percent','fixed') NOT NULL, discount_value DECIMAL(10,2) NOT NULL,
 reason VARCHAR(240) NOT NULL, items_json TEXT NOT NULL, cart_hash CHAR(64) NOT NULL,
 order_type ENUM('dine_in','takeout') NOT NULL, table_or_note VARCHAR(80) NOT NULL,
 subtotal DECIMAL(10,2) NOT NULL, discount_amount DECIMAL(10,2) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 request_key CHAR(32) NOT NULL UNIQUE, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewer_id INT UNSIGNED NULL, reviewer_name VARCHAR(120) NULL, decision_reason VARCHAR(240) NULL, reviewed_at DATETIME NULL,
 used_order_id BIGINT UNSIGNED NULL UNIQUE,
 KEY idx_discount_review(status,id), KEY idx_discount_cashier(requester_id,id),
 CONSTRAINT fk_discount_requester FOREIGN KEY(requester_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_discount_reviewer FOREIGN KEY(reviewer_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_discount_preset FOREIGN KEY(preset_id) REFERENCES discount_presets(id) ON DELETE RESTRICT,
 CONSTRAINT fk_discount_used_order FOREIGN KEY(used_order_id) REFERENCES orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS discount_profile TEXT NULL;
ALTER TABLE audit_events MODIFY COLUMN module ENUM('menu','recipe','inventory','order','kitchen','settings','discount') NOT NULL;
ALTER TABLE in_app_notifications MODIFY COLUMN request_id BIGINT UNSIGNED NULL;
ALTER TABLE in_app_notifications ADD COLUMN IF NOT EXISTS discount_request_id BIGINT UNSIGNED NULL;
ALTER TABLE in_app_notifications MODIFY COLUMN event_type ENUM('void_requested','void_approved','void_rejected','discount_requested','discount_approved','discount_rejected') NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_discount_notification ON in_app_notifications(recipient_id,discount_request_id,event_type);
-- Application-generated discount notifications use discount_request_id; void links keep their existing FK.
