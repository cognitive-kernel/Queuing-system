CREATE TABLE subscription_plans (
 months TINYINT UNSIGNED PRIMARY KEY,
 price_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 0,
 CHECK(months IN (1,3,6,12))
) ENGINE=InnoDB;
INSERT INTO subscription_plans(months) VALUES(1),(3),(6),(12);
CREATE TABLE subscription_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 months TINYINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 token CHAR(64) NOT NULL UNIQUE,
 merchant_snapshot TEXT NOT NULL,
 authority CHAR(36) NULL UNIQUE,
 provider_reference VARCHAR(128) NULL UNIQUE,
 status ENUM('requesting','awaiting','review','paid') NOT NULL DEFAULT 'requesting',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 paid_at DATETIME NULL,
 previous_until DATE NULL,
 extended_until DATE NULL,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(months) REFERENCES subscription_plans(months),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;
