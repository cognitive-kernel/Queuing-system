CREATE TABLE booking_move_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 old_slot_id BIGINT UNSIGNED NOT NULL,
 new_slot_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 FOREIGN KEY (booking_id) REFERENCES bookings(id),
 FOREIGN KEY (old_slot_id) REFERENCES slots(id),
 FOREIGN KEY (new_slot_id) REFERENCES slots(id),
 FOREIGN KEY (provider_id) REFERENCES service_providers(id),
 FOREIGN KEY (changed_by) REFERENCES users(id),
 INDEX idx_move_history_booking (booking_id,id),
 INDEX idx_move_history_org (organization_id,changed_at)
) ENGINE=InnoDB;

