<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ReceptionBookingListRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function forDate(int $organizationId, string $date): array
    {
        return $this->database->query(
            "SELECT b.id,b.reference_code,b.fee_irr,u.first_name,u.last_name,s.start_time,s.end_time,
                    r.attendance,r.service_fee_irr,q.public_number,q.status queue_status
             FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id
             LEFT JOIN booking_receptions r ON r.booking_id=b.id
             LEFT JOIN queue_tickets q ON q.booking_id=b.id
             WHERE s.organization_id=? AND s.slot_date=? AND b.status='confirmed'
             ORDER BY s.start_time,b.id",
            [$organizationId, $date]
        )->fetchAll();
    }
}
