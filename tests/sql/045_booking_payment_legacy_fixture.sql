-- Isolated MySQL 8.4 legacy fixture for migration 012 -> 045.
-- Real business data and the application schema are never modified.
CREATE DATABASE IF NOT EXISTS queue_payment_upgrade CHARACTER SET utf8mb4;
USE queue_payment_upgrade;
CREATE TABLE organizations (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE users (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE slots (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE bookings (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO organizations VALUES(1);
INSERT INTO users VALUES(1);
INSERT INTO slots VALUES(1);
INSERT INTO bookings VALUES(1);
