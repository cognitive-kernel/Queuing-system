-- M10: Append-only correction of mistakenly recorded manual collections.
-- Corrections do NOT initiate or prove a cash/bank refund.
CREATE TABLE reception_receipt_corrections (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 request_token CHAR(64) NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 approved_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_manual_receipt_correction_token(request_token),
 INDEX idx_manual_receipt_corrections_receipt(receipt_id,id),
 FOREIGN KEY(receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY(requested_by) REFERENCES users(id),
 FOREIGN KEY(approved_by) REFERENCES users(id),
 CHECK (amount_irr>0)
) ENGINE=InnoDB;
