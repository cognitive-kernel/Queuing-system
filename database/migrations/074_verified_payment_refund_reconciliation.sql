-- M08: allow finance to convert immutable bank-verified orphan payments into refund obligations.
-- Existing booking-backed obligations and closed-unpaid decisions remain unchanged.
ALTER TABLE booking_refund_obligations
    MODIFY booking_id BIGINT UNSIGNED NULL,
    MODIFY reason ENUM(
        'booking_cancellation',
        'cross_unit_tariff_difference',
        'verified_payment_reconciliation'
    ) NOT NULL;

ALTER TABLE booking_payment_reconciliation_events
    MODIFY decision ENUM('closed-unpaid','refund-required') NOT NULL;
