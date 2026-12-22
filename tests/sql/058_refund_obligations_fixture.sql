CREATE DATABASE queue_refund_upgrade;
USE queue_refund_upgrade;

CREATE TABLE organizations (
    id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE booking_payment_intents (
    id BIGINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

INSERT INTO organizations(id) VALUES(1);
INSERT INTO bookings(id) VALUES(1);
INSERT INTO booking_payment_intents(id) VALUES(1);
