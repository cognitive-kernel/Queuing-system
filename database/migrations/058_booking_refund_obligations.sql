-- P0-04: track refunds that are owed but have not yet been paid externally.
-- Creating an obligation never claims that money has been transferred.
CREATE TABLE booking_refund_obligations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    amount_irr BIGINT UNSIGNED NOT NULL,
    reason ENUM('booking_cancellation','cross_unit_tariff_difference') NOT NULL,
    status ENUM('awaiting_bank_details','ready_for_payment','paid','cancelled') NOT NULL DEFAULT 'awaiting_bank_details',
    external_reference VARCHAR(128) NULL,
    proof_reference VARCHAR(500) NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_refund_obligation_payment (payment_id,status),
    KEY idx_refund_obligation_queue (organization_id,status,created_at),
    CONSTRAINT fk_refund_obligation_payment
        FOREIGN KEY (payment_id) REFERENCES booking_payment_intents(id),
    CONSTRAINT fk_refund_obligation_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id),
    CONSTRAINT fk_refund_obligation_org
        FOREIGN KEY (organization_id) REFERENCES organizations(id),
    CHECK (amount_irr > 0),
    CHECK (
        status <> 'paid'
        OR (
            external_reference IS NOT NULL AND external_reference <> ''
            AND proof_reference IS NOT NULL AND proof_reference <> ''
            AND paid_at IS NOT NULL
        )
    )
) ENGINE=InnoDB;
