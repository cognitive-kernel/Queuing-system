<?php
declare(strict_types=1);

namespace Queue\\Service;

use Queue\\Infrastructure\\Database;
use Throwable;

/**
 * Rechecks unresolved imported statement lines when a verified accounting
 * candidate becomes available after the CSV was imported.
 *
 * Exact reference, amount, direction, account method and tenant scope are
 * required. Manual decisions and revisions are never overwritten.
 */
final class BankStatementAutoReconciliationService
{
    public function __construct(private readonly Database $db) {}

    /** @return array{scanned:int,matched:int,ambiguous:int,unmatched:int} */
    public function run(int $limitPerOrganization = 5000): array
    {
        $limitPerOrganization = max(1, min(5000, $limitPerOrganization));
        $organizations = $this->db->query(
            "SELECT DISTINCT i.organization_id
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             WHERE x.match_status IN ('unmatched','ambiguous')
               AND (x.auto_reconciled_at IS NULL
                    OR x.auto_reconciled_at<=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE))
               AND NOT EXISTS(
                   SELECT 1 FROM reception_statement_dispute_decisions d
                   WHERE d.statement_line_id=x.id
               )
               AND NOT EXISTS(
                   SELECT 1 FROM reception_statement_dispute_revisions d
                   WHERE d.statement_line_id=x.id
               )
               AND NOT EXISTS(
                   SELECT 1 FROM reception_statement_match_revisions r
                   WHERE r.statement_line_id=x.id
               )
             ORDER BY i.organization_id"
        )->fetchAll();

        $stats = ['scanned'=>0,'matched'=>0,'ambiguous'=>0,'unmatched'=>0];
        foreach ($organizations as $organizationRow) {
            $org = (int)$organizationRow['organization_id'];
            $pdo = $this->db->connection();
            $pdo->beginTransaction();
            try {
                if ($this->db->query(
                    'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$org]
                )->fetchColumn() === false) {
                    $pdo->rollBack();
                    continue;
                }

                $lines = $this->db->query(
                    "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.direction,x.match_status,
                            a.method AS account_method
                     FROM reception_statement_lines x
                     JOIN reception_statement_imports i ON i.id=x.import_id
                     JOIN reception_payment_accounts a ON a.id=x.account_id
                     WHERE i.organization_id=? AND a.organization_id=?
                       AND x.match_status IN ('unmatched','ambiguous')
                       AND (x.auto_reconciled_at IS NULL
                            OR x.auto_reconciled_at<=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE))
                       AND NOT EXISTS(
                           SELECT 1 FROM reception_statement_dispute_decisions d
                           WHERE d.statement_line_id=x.id
                       )
                       AND NOT EXISTS(
                           SELECT 1 FROM reception_statement_dispute_revisions d
                           WHERE d.statement_line_id=x.id
                       )
                       AND NOT EXISTS(
                           SELECT 1 FROM reception_statement_match_revisions r
                           WHERE r.statement_line_id=x.id
                       )
                     ORDER BY x.id LIMIT ".$limitPerOrganization." FOR UPDATE",
                    [$org,$org]
                )->fetchAll();

                foreach ($lines as $line) {
                    $stats['scanned']++;
                    $receiptIds = [];
                    $paymentIds = [];
                    $refundIds = [];
                    $reference = (string)$line['external_id'];
                    $amount = (int)$line['amount_irr'];
                    $account = (int)$line['account_id'];
                    $method = (string)$line['account_method'];

                    if ($line['direction'] === 'credit') {
                        $receiptIds = $this->db->query(
                            "SELECT r.id
                             FROM reception_receipts r
                             JOIN bookings b ON b.id=r.booking_id
                             JOIN slots s ON s.id=b.slot_id
                             JOIN reception_receipt_reviews v
                               ON v.receipt_id=r.id AND v.decision='accepted'
                             WHERE s.organization_id=? AND r.account_id=? AND r.method=?
                               AND r.transaction_reference=? AND r.amount_irr=?
                               AND NOT EXISTS(
                                   SELECT 1 FROM reception_receipt_corrections c
                                   WHERE c.receipt_id=r.id
                               )
                               AND NOT EXISTS(
                                   SELECT 1 FROM reception_statement_lines m
                                   WHERE m.receipt_id=r.id
                               )
                               AND NOT EXISTS(
                                   SELECT 1 FROM reception_statement_dispute_decisions d
                                   WHERE d.receipt_id=r.id
                               )
                             ORDER BY r.id LIMIT 2 FOR UPDATE",
                            [$org,$account,$method,$reference,$amount]
                        )->fetchAll(\PDO::FETCH_COLUMN);

                        if ($method === 'transfer') {
                            $paymentIds = $this->db->query(
                                "SELECT p.id
                                 FROM booking_payment_intents p
                                 WHERE p.organization_id=? AND p.provider_reference=?
                                   AND p.payable_irr=? AND p.provider_reference IS NOT NULL
                                   AND p.paid_at IS NOT NULL
                                   AND p.status IN ('paid','review','refunded')
                                   AND NOT EXISTS(
                                       SELECT 1 FROM reception_statement_lines m
                                       WHERE m.payment_intent_id=p.id
                                   )
                                   AND NOT EXISTS(
                                       SELECT 1 FROM reception_statement_dispute_decisions d
                                       WHERE d.payment_intent_id=p.id
                                   )
                                 ORDER BY p.id LIMIT 2 FOR UPDATE",
                                [$org,$reference,$amount]
                            )->fetchAll(\PDO::FETCH_COLUMN);
                        }
                    } elseif ($line['direction'] === 'debit' && $method === 'transfer') {
                        $refundIds = $this->db->query(
                            "SELECT o.id
                             FROM booking_refund_obligations o
                             WHERE o.organization_id=? AND o.external_reference=?
                               AND o.amount_irr=? AND o.status='paid'
                               AND o.paid_at IS NOT NULL
                               AND o.proof_reference IS NOT NULL AND o.proof_reference<>''
                               AND NOT EXISTS(
                                   SELECT 1 FROM reception_statement_lines m
                                   WHERE m.refund_obligation_id=o.id
                               )
                               AND NOT EXISTS(
                                   SELECT 1 FROM reception_statement_dispute_decisions d
                                   WHERE d.refund_obligation_id=o.id
                               )
                             ORDER BY o.id LIMIT 2 FOR UPDATE",
                            [$org,$reference,$amount]
                        )->fetchAll(\PDO::FETCH_COLUMN);
                    }

                    $total = count($receiptIds)+count($paymentIds)+count($refundIds);
                    $receiptId = $total===1 && count($receiptIds)===1 ? (int)$receiptIds[0] : null;
                    $paymentId = $total===1 && count($paymentIds)===1 ? (int)$paymentIds[0] : null;
                    $refundId = $total===1 && count($refundIds)===1 ? (int)$refundIds[0] : null;
                    $status = $total>1 ? 'ambiguous' : ($total===1 ? 'matched' : 'unmatched');

                    $this->db->query(
                        'UPDATE reception_statement_lines
                         SET receipt_id=?,payment_intent_id=?,refund_obligation_id=?,
                             match_status=?,matched_by=NULL,
                             matched_at=IF(?=\'matched\',UTC_TIMESTAMP(),NULL),
                             auto_reconciled_at=UTC_TIMESTAMP()
                         WHERE id=?',
                        [$receiptId,$paymentId,$refundId,$status,$status,(int)$line['id']]
                    );
                    $stats[$status]++;

                    if ($status==='matched' || $status!==$line['match_status']) {
                        \\audit('reception.statement_auto_reconciled',$org,[
                            'statement_line_id'=>(int)$line['id'],
                            'match_status'=>$status,
                            'receipt_id'=>$receiptId,
                            'payment_intent_id'=>$paymentId,
                            'refund_obligation_id'=>$refundId,
                            'candidate_count'=>$total,
                        ],$this->db);
                    }
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $error;
            }
        }
        return $stats;
    }
}
