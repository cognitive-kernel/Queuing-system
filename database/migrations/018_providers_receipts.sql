CREATE TABLE service_providers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(180) NOT NULL,
 job_title VARCHAR(150) NOT NULL DEFAULT '',
 location_label VARCHAR(250) NOT NULL DEFAULT '',
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX idx_provider_org(organization_id,active)
) ENGINE=InnoDB;

CREATE TABLE booking_provider_assignments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 provider_name VARCHAR(180) NOT NULL,
 provider_title VARCHAR(150) NOT NULL,
 location_label VARCHAR(250) NOT NULL,
 unit_name VARCHAR(150) NOT NULL,
 company_name VARCHAR(150) NOT NULL,
 assigned_by BIGINT UNSIGNED NOT NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 FOREIGN KEY(assigned_by) REFERENCES users(id),
 INDEX idx_assignment_booking(booking_id,id)
) ENGINE=InnoDB;

CREATE TABLE issued_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_number CHAR(32) NOT NULL UNIQUE,
 booking_id BIGINT UNSIGNED NOT NULL,
 receipt_type ENUM('booking','payment','settlement','refund','change','cancellation') NOT NULL,
 snapshot_json JSON NOT NULL,
 issued_by BIGINT UNSIGNED NULL,
 issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(issued_by) REFERENCES users(id),
 INDEX idx_receipt_booking(booking_id,id)
) ENGINE=InnoDB;
