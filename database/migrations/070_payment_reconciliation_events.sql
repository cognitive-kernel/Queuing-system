-- M08: retain manager evidence for closing expired, unverified payment attempts.
CREATE TABLE IF NOT EXISTS booking_payment_reconciliation_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('closed-unpaid') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(255) NOT NULL,
 previous_status ENUM('review','awaiting') NOT NULL,
 capacity_reserved_before TINYINT UNSIGNED NOT NULL,
 slot_id BIGINT UNSIGNED NOT NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_reconciliation_payment(payment_id),
 INDEX idx_payment_reconcile_org(organization_id,decided_at,id),
 INDEX idx_payment_reconcile_actor(decided_by,decided_at),
 CONSTRAINT fk_payment_reconcile_payment
   FOREIGN KEY (payment_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 CONSTRAINT fk_payment_reconcile_org
   FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_payment_reconcile_slot
   FOREIGN KEY (slot_id) REFERENCES slots(id) ON DELETE RESTRICT,
 CONSTRAINT fk_payment_reconcile_actor
   FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT chk_payment_reconcile_capacity CHECK (capacity_reserved_before IN (0,1)),
 CONSTRAINT chk_payment_reconcile_reason CHECK (CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500),
 CONSTRAINT chk_payment_reconcile_evidence CHECK (CHAR_LENGTH(TRIM(evidence_reference)) BETWEEN 1 AND 255)
) ENGINE=InnoDB;
