-- M08/M16: fence callback verification across stale recovery claims.
-- Historical intents are untouched; only future attempts receive a claim.
ALTER TABLE booking_payment_intents
    ADD COLUMN verification_claim CHAR(32) NULL AFTER authority;
CREATE TABLE booking_payment_verification_evidence (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 verification_claim CHAR(32) NOT NULL,
 provider_reference VARCHAR(128) NOT NULL,
 observed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(payment_id) REFERENCES booking_payment_intents(id),
 UNIQUE KEY uq_verification_attempt(payment_id,verification_claim),
 INDEX idx_verification_payment(payment_id,observed_at)
) ENGINE=InnoDB;
