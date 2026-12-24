-- M06/M04: immutable history for manager-controlled physical-resource reassignment.
CREATE TABLE booking_resource_assignment_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    previous_resource_id BIGINT UNSIGNED NULL,
    new_resource_id BIGINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED NOT NULL,
    selection_method ENUM('manual') NOT NULL DEFAULT 'manual',
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_resource_assignment_booking (booking_id,id),
    KEY idx_resource_assignment_org (organization_id,changed_at),
    CONSTRAINT fk_resource_assignment_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
    CONSTRAINT fk_resource_assignment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
    CONSTRAINT fk_resource_assignment_previous FOREIGN KEY (previous_resource_id) REFERENCES bookable_resources(id),
    CONSTRAINT fk_resource_assignment_new FOREIGN KEY (new_resource_id) REFERENCES bookable_resources(id),
    CONSTRAINT fk_resource_assignment_actor FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;
