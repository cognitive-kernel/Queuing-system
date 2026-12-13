CREATE TABLE provider_services (
 provider_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 fee_override_irr BIGINT UNSIGNED NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 PRIMARY KEY(provider_id,service_id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 FOREIGN KEY(service_id) REFERENCES service_types(id),
 CHECK(fee_override_irr<=1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
