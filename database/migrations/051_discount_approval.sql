-- M10: Financial discount approval. Pending requests never change settlement.
ALTER TABLE reception_discount_policies
 ADD COLUMN direct_percent TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER max_percent,
 ADD CONSTRAINT chk_discount_direct_cap CHECK (direct_percent<=max_percent);

CREATE TABLE reception_discount_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 requested_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 request_token CHAR(64) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME NULL,
 decision_reason VARCHAR(500) NULL,
 applied_discount_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_discount_request_token(request_token),
 INDEX idx_discount_pending(organization_id,status,created_at),
 INDEX idx_discount_booking(booking_id,status),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(requested_by) REFERENCES users(id),
 FOREIGN KEY(decided_by) REFERENCES users(id),
 FOREIGN KEY(applied_discount_id) REFERENCES reception_discounts(id),
 CHECK (requested_irr>0),
 CHECK (
    (status='pending' AND decided_by IS NULL AND decided_at IS NULL AND applied_discount_id IS NULL)
 OR (status='rejected' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND applied_discount_id IS NULL)
 OR (status='approved' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND applied_discount_id IS NOT NULL)
 )
) ENGINE=InnoDB;
