CREATE TABLE IF NOT EXISTS organization_profiles (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 legal_name VARCHAR(150) NOT NULL DEFAULT '',
 registration_number VARCHAR(50) NOT NULL DEFAULT '',
 phone VARCHAR(50) NOT NULL DEFAULT '',
 email VARCHAR(254) NOT NULL DEFAULT '',
 province VARCHAR(100) NOT NULL DEFAULT '',
 city VARCHAR(100) NOT NULL DEFAULT '',
 address VARCHAR(1000) NOT NULL DEFAULT '',
 postal_code VARCHAR(20) NOT NULL DEFAULT '',
 about TEXT NOT NULL,
 latitude DECIMAL(9,6) NULL,
 longitude DECIMAL(9,6) NULL,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CHECK ((latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180))
) ENGINE=InnoDB;
