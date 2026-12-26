<?php
declare(strict_types=1);

namespace Queue\\Service;

use Queue\\Infrastructure\\Database;

/**
 * Verifies the original payment trail before a cross-unit booking transfer.
 *
 * The caller must hold the booking lock and an active transaction. This guard
 * is read-only and returns the verified payment rows for later refund allocation.
 */
final class CrossUnitTransferPaymentGuard
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @param array<string,mixed> $booking Locked source booking row.
     * @return array{payments:array,verified_paid:int}
     */
    public function assertEligible(int $sourceOrganization, int $bookingId, array $booking): array
    {
        $payments = $this->db->query(
            'SELECT i.id,i.status,i.payable_irr,i.booking_id,i.slot_id,i.customer_id,
                    i.organization_id,i.paid_at,i.provider_reference,
                    s.organization_id AS payment_slot_organization_id
             FROM booking_payment_intents i
             JOIN slots s ON s.id=i.slot_id
             WHERE i.booking_id=? ORDER BY i.id FOR UPDATE',
            [$bookingId]
        )->fetchAll();

        $financialOrganizations = [$sourceOrganization => true];
        $previousTransfers = $this->db->query(
            'SELECT source_organization_id,destination_organization_id
             FROM booking_cross_unit_transfer_history WHERE booking_id=?',
            [$bookingId]
        )->fetchAll();
        foreach ($previousTransfers as $previousTransfer) {
            $financialOrganizations[(int)$previousTransfer['source_organization_id']] = true;
            $financialOrganizations[(int)$previousTransfer['destination_organization_id']] = true;
        }

        $verifiedPaid = 0;
        foreach ($payments as $payment) {
            $paymentOrganization = (int)$payment['organization_id'];
            if ($payment['status'] !== 'paid'
                || $payment['paid_at'] === null
                || $payment['provider_reference'] === null
                || (int)$payment['booking_id'] !== $bookingId
                || (int)$payment['customer_id'] !== (int)$booking['customer_id']
                || !isset($financialOrganizations[$paymentOrganization])
                || (int)$payment['payment_slot_organization_id'] !== $paymentOrganization
                || (int)$payment['payable_irr'] < 1) {
                \\abort(409, 'وضعیت یکی از پرداخت‌های نوبت برای انتقال امن تأیید نشده است.');
            }
            if ($this->db->query(
                'SELECT id FROM booking_payment_refunds WHERE payment_id=? LIMIT 1',
                [(int)$payment['id']]
            )->fetchColumn() !== false) {
                \\abort(409, 'نوبت دارای سابقه استرداد است؛ ابتدا مغایرت مالی تعیین تکلیف شود.');
            }
            $verifiedPaid += (int)$payment['payable_irr'];
        }

        if ($verifiedPaid > (int)$booking['fee_irr']) {
            \\abort(409, 'مجموع پرداخت‌های تأییدشده از تعرفه مبدأ بیشتر است.');
        }
        if ($this->db->query(
            "SELECT id FROM booking_refund_obligations
             WHERE booking_id=? AND status<>'cancelled' LIMIT 1",
            [$bookingId]
        )->fetchColumn() !== false) {
            \\abort(409, 'این نوبت تعهد استرداد تعیین‌تکلیف‌نشده دارد.');
        }
        if ($this->db->query(
            "SELECT id FROM booking_payment_intents
             WHERE slot_id=? AND customer_id=? AND booking_id IS NULL
               AND status IN ('held','requesting','awaiting','verifying','review')
             LIMIT 1",
            [(int)$booking['source_slot_id'], (int)$booking['customer_id']]
        )->fetchColumn() !== false) {
            \\abort(409, 'پرداخت باز مربوط به زمان مبدأ باید ابتدا تعیین تکلیف شود.');
        }

        return [
            'payments' => $payments,
            'verified_paid' => $verifiedPaid,
        ];
    }
}
