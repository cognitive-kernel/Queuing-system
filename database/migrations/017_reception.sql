CREATE TABLE booking_receptions (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 attendance ENUM('waiting','arrived','serving','completed','no_show') NOT NULL DEFAULT 'waiting',
 service_fee_irr BIGINT UNSIGNED NOT NULL,
 arrived_at DATETIME NULL,
 closed_at DATETIME NULL,
 updated_by BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE reception_payment_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 method ENUM('pos','transfer') NOT NULL,
 label VARCHAR(150) NOT NULL,
 destination_identifier VARCHAR(80) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_reception_destination(organization_id,method,destination_identifier),
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;

CREATE TABLE reception_discounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;

CREATE TABLE reception_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 method ENUM('cash','pos','transfer') NOT NULL,
 account_id BIGINT UNSIGNED NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 transaction_reference VARCHAR(128) NULL,
 bank_reference VARCHAR(128) NULL,
 paid_at DATETIME NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_token CHAR(64) NOT NULL UNIQUE,
 UNIQUE KEY uq_receipt_reference(account_id,transaction_reference,paid_at),
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0),
 CHECK((method='cash' AND account_id IS NULL) OR (method IN ('pos','transfer') AND account_id IS NOT NULL AND transaction_reference IS NOT NULL AND CHAR_LENGTH(transaction_reference)>0))
) ENGINE=InnoDB;
