<?php
declare(strict_types=1);

namespace Queue\\Service;

use DateTimeImmutable;
use DateTimeZone;
use Queue\\Infrastructure\\Database;

/**
 * Checks whether a confirmed booking is still eligible for a cross-unit move.
 *
 * The caller must hold the booking lock inside the transfer transaction.
 * This guard is read-only; the transfer service owns all mutations.
 */
final class CrossUnitTransferBookingGuard
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @param array<string,mixed>|false $booking Locked source booking row.
     * @return array<string,mixed>
     */
    public function assertEligible(
        int $bookingId,
        array|false $booking,
        DateTimeImmutable $now
    ): array {
        if (!$booking || $booking['status'] !== 'confirmed'
            || new DateTimeImmutable(
                $booking['slot_date'].' '.$booking['start_time'],
                new DateTimeZone('Asia/Tehran')
            ) <= $now) {
            \\abort(409, 'این نوبت قابل انتقال نیست یا زمان آن گذشته است.');
        }
        if ($booking['service_id'] === null) {
            \\abort(409, 'برای انتقال این نوبت ابتدا خدمت مبدأ باید مشخص شود.');
        }
        if ($this->db->query(
            'SELECT booking_id FROM booking_receptions WHERE booking_id=? LIMIT 1',
            [$bookingId]
        )->fetchColumn() !== false) {
            \\abort(409, 'پذیرش نوبت آغاز شده و امکان انتقال آن وجود ندارد.');
        }
        if ($this->db->query(
            "SELECT id FROM queue_tickets
             WHERE booking_id=? AND status IN ('waiting','called','serving') LIMIT 1",
            [$bookingId]
        )->fetchColumn() !== false) {
            \\abort(409, 'نوبت در صف فعال است و ابتدا باید وضعیت صف تعیین تکلیف شود.');
        }
        if ($this->db->query(
            'SELECT id FROM reception_receipts WHERE booking_id=? LIMIT 1',
            [$bookingId]
        )->fetchColumn() !== false || $this->db->query(
            'SELECT id FROM reception_discounts WHERE booking_id=? LIMIT 1',
            [$bookingId]
        )->fetchColumn() !== false) {
            \\abort(409, 'دریافت یا تخفیف ثبت‌شده نیازمند بررسی مالی پیش از انتقال است.');
        }

        return $booking;
    }
}
