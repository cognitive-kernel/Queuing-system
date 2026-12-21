<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use Queue\Domain\ReportPeriod;
use PDOStatement;

/** M14: scoped payment reporting, preserving full-stream CSV results. */
final class PaymentReportsRepository
{
    public function __construct(private readonly Database $database) {}public function exportRows(int $org,string $from,string $to): PDOStatement {
        [$scope,$params]=(new AppointmentReportsRepository($this->database))->scope($org);
        $period=new ReportPeriod($from,$to);
        return $this->database->query("SELECT p.id,o.name,s.slot_date,p.status,p.total_irr,p.payable_irr,CASE WHEN p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL THEN p.payable_irr ELSE 0 END AS collected,COALESCE(r.refunded,0) AS refunded,CASE WHEN p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL THEN p.payable_irr-COALESCE(r.refunded,0) ELSE 0 END AS net_collected,p.provider_reference,p.paid_at,b.reference_code,b.status AS booking_status FROM booking_payment_intents p JOIN slots s ON s.id=p.slot_id JOIN organizations o ON o.id=p.organization_id LEFT JOIN bookings b ON b.id=p.booking_id LEFT JOIN (SELECT payment_id,SUM(amount_irr) refunded FROM booking_payment_refunds GROUP BY payment_id) r ON r.payment_id=p.id WHERE s.slot_date BETWEEN ? AND ?".$scope." ORDER BY s.slot_date,p.id",array_merge([$period->from,$period->to],$params));
    }
}
