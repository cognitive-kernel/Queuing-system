-- M08/M10: allow several independently verified payment records to be
-- linked to one appointment, preserving one original bank proof per intent.
-- Existing booking_id uniqueness was created by inline NULL UNIQUE in 012.
-- Add a nonunique FK-compatible index before dropping the unique index.
-- Tested on an empty development database; no financial rows are rewritten.
ALTER TABLE booking_payment_intents
    ADD INDEX idx_payment_booking(booking_id,id);
ALTER TABLE booking_payment_intents
    DROP INDEX booking_id;
