<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M14: tenant-authorized reporting; streams preserve complete result sets. */
final class ManualReceiptReportsRepository
{
    public function __construct(private readonly Database $database, private readonly AppointmentReportsRepository $appointmentReports) {}

    public static function fromCurrentConnection(): self
    {
        $database=new Database(\db());
        return new self($database,new AppointmentReportsRepository($database));
    }

/**
 * Manual collections reporting, scoped by the BOOKING'S CURRENT UNIT.
 * An accepted internal review is never represented as bank confirmation.
 * The export streams all matching rows rather than a UI-limited sample.
 */
public function rows(int $org,string $from,string $to): \PDOStatement
{
    [$scope,$params]=$this->appointmentReports->scope($org);
    $period=new \Queue\Domain\ReportPeriod($from,$to);
    return $this->database->query(
        "SELECT r.id AS receipt_id,o.name AS unit_name,s.slot_date,b.reference_code,
                r.method,COALESCE(a.label,'') AS account_label,
                r.amount_irr AS gross_irr,COALESCE(c.corrected_irr,0) AS corrected_irr,
                r.amount_irr-COALESCE(c.corrected_irr,0) AS net_irr,
                CASE WHEN r.method='cash' THEN 'cash_recorded'
                     ELSE COALESCE(v.decision,'pending') END AS review_status,
                CASE WHEN r.method='cash' OR v.decision='accepted'
                     THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END AS accepted_irr,
                CASE WHEN r.method<>'cash' AND v.id IS NULL
                     THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END AS pending_irr,
                CASE WHEN v.decision='rejected'
                     THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END AS rejected_irr,
                COALESCE(r.transaction_reference,'') AS transaction_reference,
                COALESCE(r.bank_reference,'') AS bank_reference,
                r.paid_at, r.recorded_at,
                COALESCE(v.evidence_reference,'') AS review_evidence_reference,
                COALESCE(v.reason,'') AS review_reason,v.reviewed_at,
                r.actor_id AS recorded_by, v.reviewed_by
         FROM reception_receipts r
         JOIN bookings b ON b.id=r.booking_id
         JOIN slots s ON s.id=b.slot_id
         JOIN organizations o ON o.id=s.organization_id
         LEFT JOIN reception_payment_accounts a ON a.id=r.account_id
         LEFT JOIN reception_receipt_reviews v ON v.receipt_id=r.id
         LEFT JOIN (
            SELECT receipt_id,SUM(amount_irr) AS corrected_irr
            FROM reception_receipt_corrections GROUP BY receipt_id
         ) c ON c.receipt_id=r.id
         WHERE s.slot_date BETWEEN ? AND ?".$scope."
         ORDER BY s.slot_date,r.id",
        array_merge([$period->from,$period->to],$params)
    );
}

public function summary(int $org,string $from,string $to): array
{
    // One aggregation over the complete authorized range, without loading every
    // transaction into PHP or applying a misleading LIMIT.
    [$scope,$params]=$this->appointmentReports->scope($org);
    $period=new \Queue\Domain\ReportPeriod($from,$to);
    return $this->database->query(
        "SELECT o.id,o.name,r.method,
                COUNT(*) AS receipt_count,
                COALESCE(SUM(r.amount_irr),0) AS gross_irr,
                COALESCE(SUM(COALESCE(c.corrected_irr,0)),0) AS corrected_irr,
                COALESCE(SUM(CASE WHEN r.method='cash' OR v.decision='accepted'
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) AS accepted_irr,
                COALESCE(SUM(CASE WHEN r.method<>'cash' AND v.id IS NULL
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) AS pending_irr,
                COALESCE(SUM(CASE WHEN v.decision='rejected'
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) AS rejected_irr
         FROM reception_receipts r
         JOIN bookings b ON b.id=r.booking_id
         JOIN slots s ON s.id=b.slot_id
         JOIN organizations o ON o.id=s.organization_id
         LEFT JOIN reception_receipt_reviews v ON v.receipt_id=r.id
         LEFT JOIN (
             SELECT receipt_id,SUM(amount_irr) AS corrected_irr
             FROM reception_receipt_corrections GROUP BY receipt_id
         ) c ON c.receipt_id=r.id
         WHERE s.slot_date BETWEEN ? AND ?".$scope."
         GROUP BY o.id,o.name,r.method ORDER BY o.name,r.method",
        array_merge([$period->from,$period->to],$params)
    )->fetchAll();
}

}
