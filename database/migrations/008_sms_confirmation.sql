ALTER TABLE organization_sms_templates MODIFY event_type ENUM('move','cancel','created') NOT NULL;
ALTER TABLE booking_sms_outbox MODIFY next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
