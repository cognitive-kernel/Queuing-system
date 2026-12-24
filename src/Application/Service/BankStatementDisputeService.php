<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Durable single-decision review for an imported statement line. This records
 * accounting investigation, NEVER verification from a bank/PSP API.
 */
final class BankStatementDisputeService
{
    public function __construct(private readonly Database $db) {}

    /** @return array{dispute_id:int,decision:string,receipt_id:int|null} */
    public function decide(int $org,int $lineId,string $decision,?int $receiptId,string $reason,string $evidence): array
    {
        $manager=\requireManage($org,$this->db);
        $reason=trim($reason);
        $evidence=trim($evidence);
        if($lineId<1 || !in_array($decision,['investigate','unmatched_final','manual_link'],true)
          || $reason==='' || strlen($reason)>500 || !preg_match('//u',$reason)
          || $evidence==='' || strlen($evidence)>128 || !preg_match('//u',$evidence)
          || ($decision==='manual_link' ? ($receiptId===null || $receiptId<1) : $receiptId!==null)) {
            \abort(422,'اطلاعات رسیدگی به مغایرت معتبر نیست.');
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // All financial mutations of a unit acquire this lock before receipt locks.
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $line=$this->db->query(
                "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.match_status,x.receipt_id,
                        i.imported_by,a.method AS account_method
                 FROM reception_statement_lines x
                 JOIN reception_statement_imports i ON i.id=x.import_id
                 JOIN reception_payment_accounts a ON a.id=x.account_id
                 WHERE x.id=? AND i.organization_id=? AND a.organization_id=? FOR UPDATE",
                [$lineId,$org,$org]
            )->fetch();
            if(!$line) \abort(404,'تراکنش بانکی متعلق به این واحد نیست.');
            if($line['match_status']==='matched' || $line['receipt_id']!==null)
                \abort(409,'تراکنش تطبیق‌شده قبلاً قابل بررسی مجدد نیست.');
            if($this->db->query('SELECT id FROM reception_statement_dispute_decisions WHERE statement_line_id=?',
                [$lineId])->fetchColumn()!==false) \abort(409,'برای این تراکنش قبلاً تصمیم ثبت شده است.');

            if($decision==='manual_link'){
                // Uploaded CSV is untrusted evidence: its uploader must not
                // independently approve its own manual reconciliation. This
                // also prevents a single manager from preparing both sides
                // of a fabricated bank-statement link.
                if((int)$line['imported_by']===(int)$manager['id'])
                    \abort(403,'واردکننده صورت‌حساب نمی‌تواند پیوند دستی همان فایل را تأیید کند.');
                // A human manual link is not bank API verification. However,
                // the referenced receipt must already have an independent
                // accepted internal review, not merely an unresolved/pending
                // entry. Otherwise the dispute could bypass four-eyes review.
                // Corrected, rejected or already-linked receipts remain blocked.
                $receipt=$this->db->query(
                    "SELECT r.id,r.actor_id,r.method,r.account_id,r.amount_irr,
                            COALESCE(v.decision,'pending') review_decision
                     FROM reception_receipts r
                     JOIN bookings b ON b.id=r.booking_id
                     JOIN slots s ON s.id=b.slot_id
                     LEFT JOIN reception_receipt_reviews v ON v.receipt_id=r.id
                     WHERE r.id=? AND s.organization_id=? FOR UPDATE",
                    [$receiptId,$org]
                )->fetch();
                if(!$receipt || (int)$receipt['account_id']!==(int)$line['account_id']
                   || !in_array($receipt['method'],['pos','transfer'],true)
                   || $receipt['method']!==$line['account_method']
                   || (int)$receipt['amount_irr']!==(int)$line['amount_irr']
                   || $receipt['review_decision']!=='accepted'
                   || (int)$receipt['actor_id']===(int)$manager['id']) {
                    \abort(409,'دریافت برای این مغایرت قابل پیوند نیست.');
                }
                $corrected=$this->db->query(
                    'SELECT id FROM reception_receipt_corrections WHERE receipt_id=? LIMIT 1',[$receiptId]
                )->fetchColumn();
                $alreadyLinked=$this->db->query(
                    'SELECT id FROM reception_statement_lines WHERE receipt_id=? LIMIT 1',[$receiptId]
                )->fetchColumn();
                $alreadyDecided=$this->db->query(
                    'SELECT id FROM reception_statement_dispute_decisions WHERE receipt_id=? LIMIT 1',[$receiptId]
                )->fetchColumn();
                if($corrected!==false || $alreadyLinked!==false || $alreadyDecided!==false)
                    \abort(409,'این دریافت اصلاح یا قبلاً پیوند داده شده است.');
            }
            $this->db->query(
                'INSERT INTO reception_statement_dispute_decisions(statement_line_id,decision,receipt_id,reason,evidence_reference,decided_by) VALUES(?,?,?,?,?,?)',
                [$lineId,$decision,$receiptId,$reason,$evidence,(int)$manager['id']]
            );
            $id=(int)$pdo->lastInsertId();
            \audit('reception.statement_dispute',$org,[
                'statement_line_id'=>$lineId,'decision'=>$decision,'decision_id'=>$id,
                'receipt_id'=>$receiptId
            ],$this->db);
            $pdo->commit();
            return ['dispute_id'=>$id,'decision'=>$decision,'receipt_id'=>$receiptId];
        } catch(Throwable $e){
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function queue(int $org,int $limit=100): array
    {
        $manager=\requireManage($org,$this->db);
        $limit=max(1,min(250,$limit));
        $lines=$this->db->query(
            "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.posted_at,x.match_status,
                    a.label account_label,d.decision,d.receipt_id disputed_receipt_id,
                    d.evidence_reference,d.reason,d.decided_at
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             LEFT JOIN reception_statement_dispute_decisions d ON d.statement_line_id=x.id
             WHERE i.organization_id=? AND a.organization_id=?
               AND x.match_status IN ('unmatched','ambiguous')
             ORDER BY x.id DESC LIMIT ".$limit,[$org,$org]
        )->fetchAll();
        if(!$lines)return [];

        // Offer only receipts that the current manager is legally allowed to
        // link. This replaces error-prone manual receipt-ID entry with a
        // small, prevalidated choice list while decide() repeats every check
        // under transaction/row locks before recording the decision.
        $lineIds=array_map(static fn(array $line):int=>(int)$line['id'],$lines);
        $placeholders=implode(',',array_fill(0,count($lineIds),'?'));
        $candidates=$this->db->query(
            "SELECT x.id AS statement_line_id,r.id AS receipt_id,r.transaction_reference,
                    r.paid_at,b.reference_code,u.first_name,u.last_name
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             JOIN reception_receipts r
               ON r.account_id=x.account_id AND r.amount_irr=x.amount_irr AND r.method=a.method
             JOIN bookings b ON b.id=r.booking_id
             JOIN slots s ON s.id=b.slot_id AND s.organization_id=i.organization_id
             JOIN users u ON u.id=b.customer_id
             JOIN reception_receipt_reviews v ON v.receipt_id=r.id AND v.decision='accepted'
             WHERE x.id IN (".$placeholders.")
               AND i.organization_id=? AND a.organization_id=?
               AND i.imported_by<>? AND r.actor_id<>?
               AND x.match_status IN ('unmatched','ambiguous')
               AND r.method IN ('pos','transfer')
               AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d
                              WHERE d.statement_line_id=x.id OR d.receipt_id=r.id)
               AND NOT EXISTS(SELECT 1 FROM reception_receipt_corrections c WHERE c.receipt_id=r.id)
               AND NOT EXISTS(SELECT 1 FROM reception_statement_lines linked WHERE linked.receipt_id=r.id)
             GROUP BY x.id,r.id,r.transaction_reference,r.paid_at,b.reference_code,u.first_name,u.last_name
             ORDER BY x.id,r.paid_at DESC,r.id DESC",
            array_merge($lineIds,[$org,$org,(int)$manager['id'],(int)$manager['id']])
        )->fetchAll();
        $byLine=[];
        foreach($candidates as $candidate){
            $lineId=(int)$candidate['statement_line_id'];
            $byLine[$lineId][]=[
                'receipt_id'=>(int)$candidate['receipt_id'],
                'transaction_reference'=>(string)$candidate['transaction_reference'],
                'paid_at'=>(string)$candidate['paid_at'],
                'booking_reference'=>(string)$candidate['reference_code'],
                'customer_name'=>trim((string)$candidate['first_name'].' '.(string)$candidate['last_name'])
            ];
        }
        foreach($lines as &$line){
            $line['linkable_receipts']=$byLine[(int)$line['id']]??[];
        }
        unset($line);
        return $lines;
    }
}
