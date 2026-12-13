CREATE TABLE IF NOT EXISTS booking_payment_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 external_reference VARCHAR(128) NOT NULL,
 reason VARCHAR(500) NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_refund_reference(payment_id,external_reference),
 FOREIGN KEY(payment_id) REFERENCES booking_payment_intents(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;
