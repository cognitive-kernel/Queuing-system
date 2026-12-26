-- M10: automatically reconcile completed outbound refunds from bank statements.
-- A refund is a valid candidate only after finance recorded its external transfer and proof.
ALTER TABLE reception_statement_lines
 ADD COLUMN refund_obligation_id BIGINT UNSIGNED NULL AFTER payment_intent_id,
 ADD UNIQUE KEY uq_statement_refund_obligation(refund_obligation_id),
 ADD CONSTRAINT fk_statement_refund_obligation
   FOREIGN KEY (refund_obligation_id) REFERENCES booking_refund_obligations(id),
 ADD CONSTRAINT chk_statement_single_refund_match_target
   CHECK ((receipt_id IS NULL OR payment_intent_id IS NULL)
      AND (receipt_id IS NULL OR refund_obligation_id IS NULL)
      AND (payment_intent_id IS NULL OR refund_obligation_id IS NULL));

ALTER TABLE reception_statement_match_revisions
 DROP CHECK reception_statement_match_revisions_chk_4,
 ADD COLUMN previous_refund_obligation_id BIGINT UNSIGNED NULL AFTER previous_payment_intent_id,
 ADD COLUMN new_refund_obligation_id BIGINT UNSIGNED NULL AFTER new_payment_intent_id,
 ADD CONSTRAINT fk_statement_match_revision_previous_refund
   FOREIGN KEY (previous_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 ADD CONSTRAINT fk_statement_match_revision_new_refund
   FOREIGN KEY (new_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 ADD CONSTRAINT chk_statement_match_revision_refund_targets
   CHECK ((previous_receipt_id IS NULL OR previous_payment_intent_id IS NULL)
      AND (previous_receipt_id IS NULL OR previous_refund_obligation_id IS NULL)
      AND (previous_payment_intent_id IS NULL OR previous_refund_obligation_id IS NULL)
      AND (new_receipt_id IS NULL OR new_payment_intent_id IS NULL)
      AND (new_receipt_id IS NULL OR new_refund_obligation_id IS NULL)
      AND (new_payment_intent_id IS NULL OR new_refund_obligation_id IS NULL)),
 ADD CONSTRAINT chk_statement_match_revision_refund_status
   CHECK ((new_match_status='matched' AND (new_receipt_id IS NOT NULL OR new_payment_intent_id IS NOT NULL OR new_refund_obligation_id IS NOT NULL))
       OR (new_match_status='unmatched' AND new_receipt_id IS NULL AND new_payment_intent_id IS NULL AND new_refund_obligation_id IS NULL));
