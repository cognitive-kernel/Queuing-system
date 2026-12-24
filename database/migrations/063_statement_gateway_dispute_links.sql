-- M10/M16: independently reviewed manual links to verified gateway payments.
ALTER TABLE reception_statement_dispute_decisions
 MODIFY decision ENUM('investigate','unmatched_final','manual_link','manual_payment_link') NOT NULL,
 ADD COLUMN payment_intent_id BIGINT UNSIGNED NULL AFTER receipt_id,
 ADD UNIQUE KEY uq_statement_dispute_payment(payment_intent_id),
 ADD CONSTRAINT fk_statement_dispute_payment_intent
   FOREIGN KEY (payment_intent_id) REFERENCES booking_payment_intents(id),
 ADD CONSTRAINT chk_statement_dispute_payment_target
   CHECK ((decision='manual_payment_link' AND payment_intent_id IS NOT NULL AND receipt_id IS NULL)
       OR (decision<>'manual_payment_link' AND payment_intent_id IS NULL));
