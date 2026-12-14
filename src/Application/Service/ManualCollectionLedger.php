<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/**
 * Consistent accounting projection for cash and manual POS/transfers.
 * POS/transfer submissions remain pending until independently attested by
 * a manager. This is NOT a bank gateway verification.
 */
final class ManualCollectionLedger
{
    public function __construct(private readonly Database $db) {}

    /** @return array{accepted_irr:int,pending_irr:int,rejected_irr:int} */
    public function totals(int $booking): array
    {
        $row=$this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN r.method='cash' OR d.decision='accepted'
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) accepted_irr,
                COALESCE(SUM(CASE WHEN r.method<>'cash' AND d.id IS NULL
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) pending_irr,
                COALESCE(SUM(CASE WHEN d.decision='rejected'
                    THEN r.amount_irr-COALESCE(c.corrected_irr,0) ELSE 0 END),0) rejected_irr
             FROM reception_receipts r
             LEFT JOIN reception_receipt_reviews d ON d.receipt_id=r.id
             LEFT JOIN (
                 SELECT receipt_id,SUM(amount_irr) corrected_irr
                 FROM reception_receipt_corrections GROUP BY receipt_id
             ) c ON c.receipt_id=r.id
             WHERE r.booking_id=?",[$booking]
        )->fetch();
        return [
            'accepted_irr'=>(int)$row['accepted_irr'],
            'pending_irr'=>(int)$row['pending_irr'],
            'rejected_irr'=>(int)$row['rejected_irr']
        ];
    }
}
