CREATE TABLE subscription_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 external_reference VARCHAR(128) NOT NULL,
 reason VARCHAR(250) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_subscription_refund_reference(payment_id,external_reference),
 FOREIGN KEY(payment_id) REFERENCES subscription_payments(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
