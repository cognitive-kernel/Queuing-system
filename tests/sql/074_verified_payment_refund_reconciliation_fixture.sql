CREATE DATABASE queue_payment_review_upgrade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE queue_payment_review_upgrade;

CREATE TABLE booking_refund_obligations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason ENUM('booking_cancellation','cross_unit_tariff_difference') NOT NULL,
 status ENUM('awaiting_bank_details','ready_for_payment','paid','cancelled') NOT NULL DEFAULT 'awaiting_bank_details'
) ENGINE=InnoDB;
INSERT INTO booking_refund_obligations(payment_id,booking_id,organization_id,amount_irr,reason)
VALUES(1,1,1,250000,'booking_cancellation');

CREATE TABLE booking_payment_reconciliation_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('closed-unpaid') NOT NULL
) ENGINE=InnoDB;
INSERT INTO booking_payment_reconciliation_events(payment_id,decision) VALUES(1,'closed-unpaid');
