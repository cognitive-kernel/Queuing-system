-- M10: immutable manual accounting review for POS/transfer submissions.
-- A manager's acceptance is NOT a bank API verification or proof of transfer.
CREATE TABLE reception_receipt_reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('accepted','rejected') NOT NULL,
 reviewed_by BIGINT UNSIGNED NOT NULL,
 evidence_reference VARCHAR(128) NULL,
 reason VARCHAR(500) NOT NULL,
 reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reception_receipt_review(receipt_id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (reviewed_by) REFERENCES users(id),
 CHECK (CHAR_LENGTH(reason)>0),
 CHECK (decision='rejected' OR (evidence_reference IS NOT NULL AND CHAR_LENGTH(evidence_reference)>0))
) ENGINE=InnoDB;
