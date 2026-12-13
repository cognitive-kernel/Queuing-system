-- M08/M10: distinguish capacity-bearing initial checkout holds from
-- top-ups of already confirmed bookings. Existing records default booking.
ALTER TABLE booking_payment_intents
    ADD COLUMN purpose ENUM('booking','topup') NOT NULL DEFAULT 'booking' AFTER booking_id;
