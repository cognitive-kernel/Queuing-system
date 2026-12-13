ALTER TABLE booking_payment_intents MODIFY status ENUM('held','requesting','awaiting','verifying','paid','expired','failed','review','refunded') NOT NULL DEFAULT 'held';
