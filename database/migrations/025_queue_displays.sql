CREATE TABLE queue_displays (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 mode ENUM('grid','slide','hybrid','single') NOT NULL DEFAULT 'grid',
 refresh_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 5,
 slide_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 10,
 announcement_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 8,
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(refresh_seconds BETWEEN 2 AND 60),
 CHECK(slide_seconds BETWEEN 5 AND 60),
 CHECK(announcement_seconds BETWEEN 3 AND 30)
) ENGINE=InnoDB;
CREATE TABLE queue_display_providers (
 display_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 sort_order INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(display_id,provider_id),
 FOREIGN KEY(display_id) REFERENCES queue_displays(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id)
) ENGINE=InnoDB;
