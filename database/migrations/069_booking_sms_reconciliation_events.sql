-- M07: retain manager evidence and decisions for ambiguous SMS dispatches.
CREATE TABLE IF NOT EXISTS booking_sms_reconciliation_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 notification_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('accepted','not-accepted') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(255) NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL,
 claimed_at DATETIME NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_sms_reconcile_notification(notification_id,id),
 INDEX idx_sms_reconcile_org(organization_id,decided_at,id),
 CONSTRAINT fk_sms_reconcile_notification
   FOREIGN KEY (notification_id) REFERENCES booking_sms_outbox(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sms_reconcile_organization
   FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sms_reconcile_actor
   FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT chk_sms_reconcile_reason CHECK (CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500),
 CONSTRAINT chk_sms_reconcile_evidence CHECK (CHAR_LENGTH(TRIM(evidence_reference)) BETWEEN 1 AND 255)
) ENGINE=InnoDB;
