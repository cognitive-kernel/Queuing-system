-- Minimal pre-040 schema to test the upgrade without modifying the main test DB.
CREATE DATABASE IF NOT EXISTS queue_specialty_upgrade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE queue_specialty_upgrade;
CREATE TABLE organizations (
 id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;
CREATE TABLE service_providers (
 id BIGINT UNSIGNED PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(180) NOT NULL,
 job_title VARCHAR(150) NOT NULL DEFAULT '',
 location_label VARCHAR(250) NOT NULL DEFAULT '',
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX idx_provider_org(organization_id,active)
) ENGINE=InnoDB;
INSERT INTO organizations(id) VALUES(1),(2);
INSERT INTO service_providers(id,organization_id,full_name,job_title) VALUES
 (1,1,'Nail artist A','کاشت ناخن'),
 (2,1,'Nail artist B','کاشت ناخن'),
 (3,1,'Cardiologist','متخصص قلب'),
 (4,2,'Nail artist C','کاشت ناخن');
