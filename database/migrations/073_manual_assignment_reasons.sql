-- M13: preserve reasons and previous provider IDs for manual assignment changes.
ALTER TABLE booking_provider_assignments
 ADD COLUMN previous_provider_id BIGINT UNSIGNED NULL AFTER assigned_by,
 ADD COLUMN reason VARCHAR(500) NULL AFTER previous_provider_id,
 ADD KEY idx_assignment_previous_provider(previous_provider_id),
 ADD CONSTRAINT chk_booking_provider_assignment_reason
 CHECK(previous_provider_id IS NULL OR (reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500));

ALTER TABLE booking_resource_assignment_history
 ADD COLUMN reason VARCHAR(500) NULL AFTER selection_method;
