ALTER TABLE in_app_notifications
 ADD COLUMN IF NOT EXISTS order_id BIGINT UNSIGNED NULL;
ALTER TABLE in_app_notifications MODIFY COLUMN event_type
 ENUM('void_requested','void_approved','void_rejected','discount_requested','discount_approved','discount_rejected','order_ready') NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_ready_notification
 ON in_app_notifications(recipient_id,order_id,event_type);
-- Retain notifications with their order; deleting disposable orders removes their notices.
ALTER TABLE in_app_notifications ADD CONSTRAINT fk_notification_order
 FOREIGN KEY IF NOT EXISTS (order_id) REFERENCES orders(id) ON DELETE CASCADE;
