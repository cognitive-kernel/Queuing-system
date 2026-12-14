-- M10/M16: immutable decisions on uploaded statement discrepancies.
-- A recorded decision is a human review, never proof of bank settlement.
CREATE TABLE reception_statement_dispute_decisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 statement_line_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('investigate','unmatched_final','manual_link') NOT NULL,
 receipt_id BIGINT UNSIGNED NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(128) NOT NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_statement_dispute_decision(statement_line_id),
 UNIQUE KEY uq_statement_dispute_receipt(receipt_id),
 FOREIGN KEY (statement_line_id) REFERENCES reception_statement_lines(id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (decided_by) REFERENCES users(id),
 CHECK (CHAR_LENGTH(reason)>0),
 CHECK (CHAR_LENGTH(evidence_reference)>0),
 CHECK ((decision='manual_link' AND receipt_id IS NOT NULL) OR
        (decision<>'manual_link' AND receipt_id IS NULL))
) ENGINE=InnoDB;
