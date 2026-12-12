CREATE TABLE organization_tariffs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 valid_from DATE NOT NULL,
 valid_to DATE NOT NULL,
 weekday TINYINT UNSIGNED NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 fee_irr BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX ix_tariff_lookup(organization_id,valid_from,valid_to,id),
 CHECK(valid_from<=valid_to),
 CHECK(weekday IS NULL OR weekday<=6),
 CHECK(start_time<end_time)
) ENGINE=InnoDB;
