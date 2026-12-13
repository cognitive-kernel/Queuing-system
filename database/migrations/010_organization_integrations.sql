CREATE TABLE IF NOT EXISTS organization_integrations (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 sms_provider ENUM('inherit','disabled','kavenegar') NOT NULL DEFAULT 'inherit',
 sms_secret TEXT NULL,
 sms_sender VARCHAR(40) NOT NULL DEFAULT '',
 payment_provider ENUM('inherit','disabled','zarinpal') NOT NULL DEFAULT 'inherit',
 payment_secret TEXT NULL,
 booking_mode ENUM('inherit','free','deposit','full') NOT NULL DEFAULT 'inherit',
 deposit_percent TINYINT UNSIGNED NOT NULL DEFAULT 30,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CHECK(deposit_percent BETWEEN 1 AND 100)
) ENGINE=InnoDB;
