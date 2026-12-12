<?php
declare(strict_types=1);

function cancelCustomerBooking(int $id, int $customerId): void
{
    db()->beginTransaction();
    try {
        $org = query('SELECT s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND b.customer_id=?', [$id, $customerId])->fetchColumn();
        if (!$org) {
            abort(409, 'این نوبت قابل لغو نیست.');
        }
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]);
        $booking = query('SELECT b.*,s.slot_date,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=? AND b.customer_id=? FOR UPDATE', [$id, $customerId])->fetch();
        if (!$booking || $booking['status'] !== 'confirmed' || ($booking['slot_date'].' '.substr($booking['start_time'],0,5)) <= date('Y-m-d H:i')) {
            abort(409, 'این نوبت قابل لغو نیست.');
        }
        query("UPDATE bookings SET status='cancelled',cancelled_at=UTC_TIMESTAMP() WHERE id=?", [$id]);
        if (query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0', [$booking['slot_id']])->rowCount() !== 1) {
            abort(409, 'عدم تطابق ظرفیت');
        }
        audit('booking.cancelled', (int)$org, ['booking'=>$id]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}
