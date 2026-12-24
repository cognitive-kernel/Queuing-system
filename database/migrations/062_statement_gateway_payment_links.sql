-- M10/M16: exact statement reconciliation for already-verified gateway payments.
-- Statement imports remain operator-supplied evidence, not provider API verification.
ALTER TABLE reception_statement_lines
 ADD COLUMN payment_intent_id BIGINT UNSIGNED NULL AFTER receipt_id,
 ADD UNIQUE KEY uq_statement_payment_intent(payment_intent_id),
 ADD CONSTRAINT fk_statement_payment_intent
   FOREIGN KEY (payment_intent_id) REFERENCES booking_payment_intents(id),
 ADD CONSTRAINT chk_statement_single_match_target
   CHECK (receipt_id IS NULL OR payment_intent_id IS NULL);
