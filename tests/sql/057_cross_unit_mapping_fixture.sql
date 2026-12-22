CREATE DATABASE queue_cross_unit_upgrade;
USE queue_cross_unit_upgrade;

CREATE TABLE organizations (
    id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE users (
    id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE service_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    fee_irr BIGINT UNSIGNED NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_service_name (organization_id,name),
    FOREIGN KEY (organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;

INSERT INTO organizations(id) VALUES(1),(2);
INSERT INTO users(id) VALUES(1);
INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr)
VALUES(1,'Source service',30,100000),(2,'Destination service',30,150000);
