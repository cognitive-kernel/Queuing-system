-- M10: let an independent manager manually resolve an outgoing refund statement line.
ALTER TABLE reception_statement_dispute_decisions
 MODIFY decision ENUM('investigate','unmatched_final','manual_link','manual_payment_link','manual_refund_link') NOT NULL,
 ADD COLUMN refund_obligation_id BIGINT UNSIGNED NULL AFTER payment_intent_id,
 ADD UNIQUE KEY uq_statement_dispute_refund(refund_obligation_id),
 ADD CONSTRAINT fk_statement_dispute_refund
   FOREIGN KEY (refund_obligation_id) REFERENCES booking_refund_obligations(id),
 ADD CONSTRAINT chk_statement_dispute_refund_target
   CHECK ((decision='manual_refund_link' AND refund_obligation_id IS NOT NULL AND receipt_id IS NULL AND payment_intent_id IS NULL)
       OR (decision<>'manual_refund_link' AND refund_obligation_id IS NULL));

ALTER TABLE reception_statement_dispute_revisions
 MODIFY previous_decision ENUM('investigate','unmatched_final','manual_link','manual_payment_link','manual_refund_link') NOT NULL,
 ADD COLUMN previous_refund_obligation_id BIGINT UNSIGNED NULL AFTER previous_payment_intent_id,
 ADD CONSTRAINT fk_statement_dispute_revision_refund
   FOREIGN KEY (previous_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 ADD CONSTRAINT chk_statement_dispute_revision_refund_target
   CHECK ((previous_receipt_id IS NULL OR previous_refund_obligation_id IS NULL)
      AND (previous_payment_intent_id IS NULL OR previous_refund_obligation_id IS NULL));
