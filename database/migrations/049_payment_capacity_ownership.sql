-- M08/M16: each original bank intent owns at most one explicit slot hold.
-- Booked, verified/released and top-up intents must never release a slot.
-- Requires migrations 045-048 and MySQL 8.4 / InnoDB.
ALTER TABLE booking_payment_intents
    ADD COLUMN capacity_reserved TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER purpose,
    ADD CONSTRAINT chk_payment_capacity_reserved CHECK (capacity_reserved IN (0,1));

-- Historical held/awaiting/verifying/review booking intents are the only
-- records that can still own a hold. Verified review rows (paid_at IS NOT
-- NULL) were already released, and paid intents now belong to bookings.
UPDATE booking_payment_intents
SET capacity_reserved=CASE
    WHEN purpose='booking'
      AND status IN ('held','requesting','awaiting','verifying','review')
      AND paid_at IS NULL
      AND booking_id IS NULL
    THEN 1 ELSE 0 END;
