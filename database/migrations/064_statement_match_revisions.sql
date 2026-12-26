-- M10: append-only audit trail for correcting exact automatic statement matches.
-- Imported statement evidence remains untouched; only the reconciliation pointer changes.
CREATE TABLE reception_statement_match_revisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 statement_line_id BIGINT UNSIGNED NOT NULL,
 previous_receipt_id BIGINT UNSIGNED NULL,
 previous_payment_intent_id BIGINT UNSIGNED NULL,
 new_receipt_id BIGINT UNSIGNED NULL,
 new_payment_intent_id BIGINT UNSIGNED NULL,
 previous_match_status ENUM('matched','unmatched','ambiguous') NOT NULL,
 previous_matched_by BIGINT UNSIGNED NULL,
 previous_matched_at DATETIME NULL,
 new_match_status ENUM('matched','unmatched') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(128) NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_statement_match_revision_line(statement_line_id,id),
 KEY idx_statement_match_revision_actor(changed_by,changed_at),
 FOREIGN KEY(statement_line_id) REFERENCES reception_statement_lines(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_receipt_id) REFERENCES reception_receipts(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_payment_intent_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY(new_receipt_id) REFERENCES reception_receipts(id) ON DELETE RESTRICT,
 FOREIGN KEY(new_payment_intent_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_matched_by) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(CHAR_LENGTH(reason)>0),
 CHECK(CHAR_LENGTH(evidence_reference)>0),
 CHECK((previous_receipt_id IS NULL OR previous_payment_intent_id IS NULL)
   AND (new_receipt_id IS NULL OR new_payment_intent_id IS NULL)),
 CHECK((new_match_status='matched' AND (new_receipt_id IS NOT NULL OR new_payment_intent_id IS NOT NULL))
   OR (new_match_status='unmatched' AND new_receipt_id IS NULL AND new_payment_intent_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
