-- M10/M16: auditable bank/POS statement ingestion and independent matching.
-- Never treat manager attestation as an actual bank API verification.
CREATE TABLE reception_statement_imports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 source_label VARCHAR(128) NOT NULL,
 file_sha256 CHAR(64) NOT NULL,
 line_count INT UNSIGNED NOT NULL DEFAULT 0,
 imported_by BIGINT UNSIGNED NOT NULL,
 imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reception_statement_file(organization_id,account_id,file_sha256),
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 FOREIGN KEY (account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY (imported_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE reception_statement_lines (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 import_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 line_number INT UNSIGNED NOT NULL,
 external_id VARCHAR(128) NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 posted_at DATETIME NOT NULL,
 description VARCHAR(500) NULL,
 receipt_id BIGINT UNSIGNED NULL,
 match_status ENUM('unmatched','matched','ambiguous') NOT NULL DEFAULT 'unmatched',
 matched_by BIGINT UNSIGNED NULL,
 matched_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_statement_import_line(import_id,line_number),
 UNIQUE KEY uq_statement_external(account_id,external_id),
 UNIQUE KEY uq_statement_receipt(receipt_id),
 INDEX idx_statement_match(account_id,match_status),
 FOREIGN KEY (import_id) REFERENCES reception_statement_imports(id),
 FOREIGN KEY (account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (matched_by) REFERENCES users(id),
 CHECK (amount_irr>0)
) ENGINE=InnoDB;
