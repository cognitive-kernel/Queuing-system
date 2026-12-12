CREATE TABLE IF NOT EXISTS organization_reminders (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 minutes_before SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS booking_reminders (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 due_at DATETIME NOT NULL,
 INDEX idx_reminder_due(due_at),
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE organization_sms_templates MODIFY event_type ENUM('move','cancel','created','reminder') NOT NULL;
