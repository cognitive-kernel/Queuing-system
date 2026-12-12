ALTER TABLE booking_sms_outbox ADD COLUMN claimed_at DATETIME NULL AFTER next_attempt_at;
