CREATE TABLE IF NOT EXISTS held_carts (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 cashier_id INT UNSIGNED NOT NULL,
 request_key CHAR(32) NOT NULL UNIQUE,
 request_hash CHAR(64) NOT NULL,
 cart_json TEXT NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 status ENUM('held','completed','dismissed','converted') NOT NULL DEFAULT 'held',
 order_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_held_cashier (cashier_id,status,id),
 CONSTRAINT fk_held_cart_cashier FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_held_cart_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Retains every successful save key, including updates, for safe retries.
CREATE TABLE IF NOT EXISTS held_cart_saves (
 request_key CHAR(32) NOT NULL PRIMARY KEY,
 request_hash CHAR(64) NOT NULL,
 cashier_id INT UNSIGNED NOT NULL,
 held_cart_id INT UNSIGNED NULL,
 revision INT UNSIGNED NULL,
 CONSTRAINT fk_held_save_cart FOREIGN KEY (held_cart_id) REFERENCES held_carts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
