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

    /** @return array{dispute_id:int,decision:string,receipt_id:int|null,payment_intent_id:int|null,refund_obligation_id:int|null} */
    public function decide(int $org,int $lineId,string $decision,?int $receiptId,string $reason,string $evidence,?int $paymentIntentId=null,?int $refundObligationId=null): array
    {
        $manager=\requireManage($org,$this->db);
        $reason=trim($reason);
        $evidence=trim($evidence);
        $receiptTargetValid=$decision==='manual_link'
            ? ($receiptId!==null && $receiptId>0 && $paymentIntentId===null)
            : $receiptId===null;
        $paymentTargetValid=$decision==='manual_payment_link'
            ? ($paymentIntentId!==null && $paymentIntentId>0 && $receiptId===null)
            : $paymentIntentId===null;
        $refundTargetValid=$decision==='manual_refund_link'
            ? ($refundObligationId!==null && $refundObligationId>0 && $receiptId===null && $paymentIntentId===null)
            : $refundObligationId===null;
        if($lineId<1 || !in_array($decision,['investigate','unmatched_final','manual_link','manual_payment_link','manual_refund_link'],true)
          || $reason==='' || strlen($reason)>500 || !preg_match('//u',$reason)
          || $evidence==='' || strlen($evidence)>128 || !preg_match('//u',$evidence)
          || !$receiptTargetValid || !$paymentTargetValid || !$refundTargetValid) {
            \abort(422,'اطلاعات رسیدگی به مغایرت معتبر نیست.');
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // All financial mutations of a unit acquire this lock before receipt locks.
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $line=$this->db->query(
                "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.direction,x.match_status,x.receipt_id,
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
                if($line['direction']!=='credit') \abort(409,'تراکنش خروجی بانکی نمی‌تواند به دریافت ورودی متصل شود.');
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
            if($decision==='manual_payment_link'){
                if($line['direction']!=='credit') \abort(409,'تراکنش خروجی بانکی نمی‌تواند به پرداخت ورودی متصل شود.');
                // Only a transfer-account statement may be linked to a gateway
                // payment. The payment must already carry verified provider
                // evidence and match both the exact reference and amount.
                if((int)$line['imported_by']===(int)$manager['id'])
                    \abort(403,'واردکننده صورت‌حساب نمی‌تواند پیوند پرداخت همان فایل را تأیید کند.');
                $payment=$this->db->query(
                    "SELECT id,organization_id,provider_reference,payable_irr,status,paid_at
                     FROM booking_payment_intents
                     WHERE id=? AND organization_id=? FOR UPDATE",
                    [$paymentIntentId,$org]
                )->fetch();
                if(!$payment || $line['account_method']!=='transfer'
                   || (string)$payment['provider_reference']!==(string)$line['external_id']
                   || (int)$payment['payable_irr']!==(int)$line['amount_irr']
                   || $payment['paid_at']===null
                   || !in_array($payment['status'],['paid','review','refunded'],true)){
                    \abort(409,'پرداخت اینترنتی برای این مغایرت قابل پیوند نیست.');
                }
                $alreadyLinked=$this->db->query(
                    'SELECT id FROM reception_statement_lines WHERE payment_intent_id=? LIMIT 1',
                    [$paymentIntentId]
                )->fetchColumn();
                $alreadyDecided=$this->db->query(
                    'SELECT id FROM reception_statement_dispute_decisions WHERE payment_intent_id=? LIMIT 1',
                    [$paymentIntentId]
                )->fetchColumn();
                if($alreadyLinked!==false || $alreadyDecided!==false)
                    \abort(409,'این پرداخت قبلاً به یک ردیف صورت‌حساب پیوند داده شده است.');
            }
            if($decision==='manual_refund_link'){
                if($line['direction']!=='debit' || $line['account_method']!=='transfer')
                    \abort(409,'فقط برداشت حساب بانکی می‌تواند به استرداد متصل شود.');
                if((int)$line['imported_by']===(int)$manager['id'])
                    \abort(403,'واردکننده صورت‌حساب نمی‌تواند پیوند استرداد همان فایل را تأیید کند.');
                $refund=$this->db->query(
                    "SELECT id,external_reference,amount_irr,status,paid_at,proof_reference
                     FROM booking_refund_obligations WHERE id=? AND organization_id=? FOR UPDATE",
                    [$refundObligationId,$org]
                )->fetch();
                if(!$refund || (string)$refund['external_reference']!==(string)$line['external_id']
                    || (int)$refund['amount_irr']!==(int)$line['amount_irr']
                    || $refund['status']!=='paid' || $refund['paid_at']===null
                    || !is_string($refund['proof_reference']) || trim($refund['proof_reference'])==='')
                    \abort(409,'استرداد انتخاب‌شده با شناسه، مبلغ یا وضعیت این برداشت بانکی منطبق نیست.');
                $alreadyLinked=$this->db->query(
                    'SELECT id FROM reception_statement_lines WHERE refund_obligation_id=? LIMIT 1',
                    [$refundObligationId]
                )->fetchColumn();
                $alreadyDecided=$this->db->query(
                    'SELECT id FROM reception_statement_dispute_decisions WHERE refund_obligation_id=? LIMIT 1',
                    [$refundObligationId]
                )->fetchColumn();
                if($alreadyLinked!==false || $alreadyDecided!==false)
                    \abort(409,'این استرداد قبلاً به یک تراکنش بانکی متصل شده است.');
            }
            $this->db->query(
                'INSERT INTO reception_statement_dispute_decisions(statement_line_id,decision,receipt_id,payment_intent_id,refund_obligation_id,reason,evidence_reference,decided_by) VALUES(?,?,?,?,?,?,?,?)',
                [$lineId,$decision,$receiptId,$paymentIntentId,$refundObligationId,$reason,$evidence,(int)$manager['id']]
            );
            $id=(int)$pdo->lastInsertId();
            \audit('reception.statement_dispute',$org,[
                'statement_line_id'=>$lineId,'decision'=>$decision,'decision_id'=>$id,
                'receipt_id'=>$receiptId,'payment_intent_id'=>$paymentIntentId,'refund_obligation_id'=>$refundObligationId
            ],$this->db);
            $pdo->commit();
            return ['dispute_id'=>$id,'decision'=>$decision,'receipt_id'=>$receiptId,'payment_intent_id'=>$paymentIntentId,'refund_obligation_id'=>$refundObligationId];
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
            "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.posted_at,x.match_status,x.receipt_id,x.payment_intent_id,x.refund_obligation_id,
                    EXISTS(SELECT 1 FROM reception_statement_match_revisions mr WHERE mr.statement_line_id=x.id) has_match_revisions,
                    a.label account_label,d.decision,d.receipt_id disputed_receipt_id,
                    d.payment_intent_id disputed_payment_intent_id,d.refund_obligation_id disputed_refund_obligation_id,
                    d.evidence_reference,d.reason,d.decided_at
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             LEFT JOIN reception_statement_dispute_decisions d ON d.statement_line_id=x.id
             WHERE i.organization_id=? AND a.organization_id=?
               AND x.match_status IN ('unmatched','ambiguous','matched')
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
               AND x.direction='credit'
               AND x.match_status IN ('unmatched','ambiguous','matched')
               AND r.method IN ('pos','transfer')
               AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d
                              WHERE d.statement_line_id=x.id OR d.receipt_id=r.id)
               AND NOT EXISTS(SELECT 1 FROM reception_receipt_corrections c WHERE c.receipt_id=r.id)
               AND NOT EXISTS(SELECT 1 FROM reception_statement_lines linked WHERE linked.receipt_id=r.id AND linked.id<>x.id)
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
                'booking_reference'=>$candidate['reference_code']===null?null:(string)$candidate['reference_code'],
                'customer_name'=>trim((string)$candidate['first_name'].' '.(string)$candidate['last_name'])
            ];
        }
        $paymentCandidates=$this->db->query(
            "SELECT x.id AS statement_line_id,p.id AS payment_intent_id,p.provider_reference,
                    p.paid_at,p.status,p.purpose,b.reference_code,u.first_name,u.last_name
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             JOIN booking_payment_intents p
               ON p.organization_id=i.organization_id
              AND p.provider_reference=x.external_id AND p.payable_irr=x.amount_irr
             LEFT JOIN bookings b ON b.id=p.booking_id
             JOIN users u ON u.id=p.customer_id
             WHERE x.id IN (".$placeholders.")
               AND i.organization_id=? AND a.organization_id=? AND a.method='transfer'
               AND i.imported_by<>?
               AND x.direction='credit'
               AND x.match_status IN ('unmatched','ambiguous','matched')
               AND p.status IN ('paid','review','refunded') AND p.paid_at IS NOT NULL
               AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d
                              WHERE d.statement_line_id=x.id OR d.payment_intent_id=p.id)
               AND NOT EXISTS(SELECT 1 FROM reception_statement_lines linked WHERE linked.payment_intent_id=p.id AND linked.id<>x.id)
             GROUP BY x.id,p.id,p.provider_reference,p.paid_at,p.status,p.purpose,
                      b.reference_code,u.first_name,u.last_name
             ORDER BY x.id,p.paid_at DESC,p.id DESC",
            array_merge($lineIds,[$org,$org,(int)$manager['id']])
        )->fetchAll();
        $paymentsByLine=[];
        foreach($paymentCandidates as $candidate){
            $lineId=(int)$candidate['statement_line_id'];
            $paymentsByLine[$lineId][]=[
                'payment_intent_id'=>(int)$candidate['payment_intent_id'],
                'provider_reference'=>(string)$candidate['provider_reference'],
                'paid_at'=>(string)$candidate['paid_at'],
                'status'=>(string)$candidate['status'],
                'purpose'=>(string)$candidate['purpose'],
                'booking_reference'=>$candidate['reference_code']===null?null:(string)$candidate['reference_code'],
                'customer_name'=>trim((string)$candidate['first_name'].' '.(string)$candidate['last_name'])
            ];
        }
        $refundCandidates=$this->db->query(
            "SELECT x.id AS statement_line_id,o.id AS refund_obligation_id,o.external_reference,
                    o.amount_irr,o.paid_at,o.reason,b.reference_code,u.first_name,u.last_name
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             JOIN booking_refund_obligations o
               ON o.organization_id=i.organization_id AND o.external_reference=x.external_id
                  AND o.amount_irr=x.amount_irr AND o.status='paid'
                  AND o.paid_at IS NOT NULL AND o.proof_reference IS NOT NULL AND o.proof_reference<>''
             JOIN booking_payment_intents p
               ON p.id=o.payment_id AND p.organization_id=o.organization_id
             LEFT JOIN bookings b ON b.id=o.booking_id AND b.customer_id=p.customer_id
             JOIN users u ON u.id=p.customer_id
             WHERE x.id IN (".$placeholders.")
               AND i.organization_id=? AND a.organization_id=? AND a.method='transfer'
               AND i.imported_by<>?
               AND x.direction='debit'
               AND x.match_status IN ('unmatched','ambiguous','matched')
               AND NOT EXISTS(SELECT 1 FROM reception_statement_lines linked
                              WHERE linked.refund_obligation_id=o.id AND linked.id<>x.id)
               AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d
                              WHERE d.statement_line_id=x.id OR d.refund_obligation_id=o.id)
             GROUP BY x.id,o.id,o.external_reference,o.amount_irr,o.paid_at,o.reason,b.reference_code,u.first_name,u.last_name
             ORDER BY x.id,o.paid_at DESC,o.id DESC",
            array_merge($lineIds,[$org,$org,(int)$manager['id']])
        )->fetchAll();
        $refundsByLine=[];
        foreach($refundCandidates as $candidate){
            $refundsByLine[(int)$candidate['statement_line_id']][]=[
                'refund_obligation_id'=>(int)$candidate['refund_obligation_id'],
                'external_reference'=>(string)$candidate['external_reference'],
                'amount_irr'=>(int)$candidate['amount_irr'],
                'paid_at'=>(string)$candidate['paid_at'],
                'reason'=>(string)$candidate['reason'],
                'booking_reference'=>$candidate['reference_code']===null?null:(string)$candidate['reference_code'],
                'customer_name'=>trim((string)$candidate['first_name'].' '.(string)$candidate['last_name'])
            ];
        }
        foreach($lines as &$line){
            $line['linkable_receipts']=$byLine[(int)$line['id']]??[];
            $line['linkable_payments']=$paymentsByLine[(int)$line['id']]??[];
            $line['linkable_refunds']=$refundsByLine[(int)$line['id']]??[];
        }
        unset($line);
        return $lines;
    }
}
