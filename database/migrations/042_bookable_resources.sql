-- M04/M05 optional resource model: execute against the pre-042 schema.
CREATE TABLE bookable_resources (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 resource_type ENUM('chair','room','machine','bay','other') NOT NULL DEFAULT 'other',
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_resource_name (organization_id,name),
 UNIQUE KEY uq_resource_scoped (organization_id,id),
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 CHECK (capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;

CREATE TABLE resource_services (
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (organization_id,resource_id,service_id),
 INDEX idx_resource_service (organization_id,service_id),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 FOREIGN KEY (service_id) REFERENCES service_types(id)
) ENGINE=InnoDB;

ALTER TABLE bookings
 ADD COLUMN resource_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_booking_resource FOREIGN KEY (resource_id) REFERENCES bookable_resources(id);
ALTER TABLE booking_payment_intents
 ADD COLUMN resource_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_payment_resource FOREIGN KEY (resource_id) REFERENCES bookable_resources(id);
