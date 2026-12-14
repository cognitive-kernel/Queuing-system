-- M04: extra provider-specific opening windows; default weekly schedule unchanged.
CREATE TABLE IF NOT EXISTS provider_date_openings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 opening_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 note VARCHAR(250) NOT NULL DEFAULT '',
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_date_openings(provider_id,opening_date,start_time),
 CHECK(end_time>start_time),
 CHECK(capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;
