ALTER TABLE booking_sms_outbox ADD COLUMN event_type VARCHAR(16) NOT NULL DEFAULT 'legacy', ADD COLUMN superseded_at DATETIME NULL, ADD INDEX idx_sms_booking_event(booking_id,event_type,status);
