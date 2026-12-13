CREATE TABLE service_types (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 duration_minutes SMALLINT UNSIGNED NOT NULL,
 fee_irr BIGINT UNSIGNED NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_service_name(organization_id,name),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(duration_minutes BETWEEN 5 AND 240),
 CHECK(fee_irr<=1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
