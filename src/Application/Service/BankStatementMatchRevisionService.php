<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Corrects an automatic statement match without rewriting imported evidence.
 * Every old/new link is retained in an append-only revision ledger.
 */
final class BankStatementMatchRevisionService
{
    public function __construct(private readonly Database $db) {}

    public function revise(
        int $org,
        int $lineId,
        ?int $receiptId,
        ?int $paymentIntentId,
        string $reason,
        string $evidence,
        ?int $refundObligationId = null
    ): array {
        $manager=\requireManage($org,$this->db);
        $reason=trim($reason);
        $evidence=trim($evidence);
        if($lineId<1 || ($receiptId!==null && $receiptId<1)
            || ($paymentIntentId!==null && $paymentIntentId<1)
            || ($refundObligationId!==null && $refundObligationId<1)
            || (count(array_filter([$receiptId,$paymentIntentId,$refundObligationId],static fn($id):bool=>$id!==null))>1)
            || $reason==='' || strlen($reason)>500 || !preg_match('//u',$reason)
            || $evidence==='' || strlen($evidence)>128 || !preg_match('//u',$evidence)) {
            \abort(422,'اطلاعات اصلاح تطبیق معتبر نیست.');
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $line=$this->db->query(
                "SELECT x.id,x.account_id,x.external_id,x.amount_irr,x.direction,x.match_status,x.receipt_id,x.payment_intent_id,x.refund_obligation_id,x.matched_by,x.matched_at,
                        i.imported_by,a.method AS account_method
                 FROM reception_statement_lines x
                 JOIN reception_statement_imports i ON i.id=x.import_id
                 JOIN reception_payment_accounts a ON a.id=x.account_id
                 WHERE x.id=? AND i.organization_id=? AND a.organization_id=? FOR UPDATE",
                [$lineId,$org,$org]
            )->fetch();
            if(!$line) \abort(404,'تراکنش بانکی متعلق به این واحد نیست.');
            // A line with an active manual dispute decision has a separate
            // authoritative workflow. Require the manager to reopen that
            // decision (which archives it) before changing the match again.
            if($this->db->query(
                'SELECT id FROM reception_statement_dispute_decisions WHERE statement_line_id=? LIMIT 1',
                [$lineId]
            )->fetchColumn()!==false) {
                \\abort(409,'ابتدا تصمیم رسیدگی دستی را با ثبت علت و مدرک بازگشایی کنید؛ سپس تطبیق را اصلاح کنید.');
            }
            $hasRevision=$this->db->query(
                'SELECT id FROM reception_statement_match_revisions WHERE statement_line_id=? LIMIT 1',[$lineId]
            )->fetchColumn()!==false;
            if(!in_array($line['match_status'],['matched','unmatched'],true)
                || ($line['match_status']==='matched' && $line['receipt_id']===null && $line['payment_intent_id']===null && $line['refund_obligation_id']===null)
                || ($line['match_status']==='unmatched' && !$hasRevision))
                \abort(409,'فقط تطبیق خودکار یا ردیفی که قبلاً اصلاح شده قابل بازبینی است.');
            if((int)$line['imported_by']===(int)$manager['id'])
                \abort(403,'واردکننده صورت‌حساب نمی‌تواند تطبیق همان فایل را اصلاح کند.');
            if($receiptId===(isset($line['receipt_id'])?(int)$line['receipt_id']:null)
                && $paymentIntentId===(isset($line['payment_intent_id'])?(int)$line['payment_intent_id']:null)
                && $refundObligationId===(isset($line['refund_obligation_id'])?(int)$line['refund_obligation_id']:null))
                \abort(409,'تطبیق جدید با تطبیق فعلی یکسان است.');

            if($receiptId!==null) {
                if($line['direction']!=='credit') \abort(409,'تراکنش خروجی بانکی نمی‌تواند به دریافت ورودی متصل شود.');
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
                    || $receipt['method']!==$line['account_method']
                    || !in_array($receipt['method'],['pos','transfer'],true)
                    || (int)$receipt['amount_irr']!==(int)$line['amount_irr']
                    || $receipt['review_decision']!=='accepted'
                    || (int)$receipt['actor_id']===(int)$manager['id'])
                    \abort(409,'دریافت انتخاب‌شده برای این تطبیق قابل استفاده نیست.');
                if($this->db->query('SELECT id FROM reception_receipt_corrections WHERE receipt_id=? LIMIT 1',[$receiptId])->fetchColumn()!==false
                    || $this->db->query('SELECT id FROM reception_statement_lines WHERE receipt_id=? AND id<>? LIMIT 1',[$receiptId,$lineId])->fetchColumn()!==false
                    || $this->db->query('SELECT id FROM reception_statement_dispute_decisions WHERE receipt_id=? LIMIT 1',[$receiptId])->fetchColumn()!==false)
                    \abort(409,'دریافت انتخاب‌شده قبلاً اصلاح یا به تراکنش دیگری متصل شده است.');
            } elseif($paymentIntentId!==null) {
                if($line['direction']!=='credit') \abort(409,'تراکنش خروجی بانکی نمی‌تواند به پرداخت ورودی متصل شود.');
                $payment=$this->db->query(
                    "SELECT id,provider_reference,payable_irr,status,paid_at
                     FROM booking_payment_intents WHERE id=? AND organization_id=? FOR UPDATE",
                    [$paymentIntentId,$org]
                )->fetch();
                if(!$payment || $line['account_method']!=='transfer'
                    || (string)$payment['provider_reference']!==(string)$line['external_id']
                    || (int)$payment['payable_irr']!==(int)$line['amount_irr']
                    || $payment['paid_at']===null
                    || !in_array($payment['status'],['paid','review','refunded'],true))
                    \abort(409,'پرداخت اینترنتی انتخاب‌شده با شناسه و مبلغ این تراکنش منطبق نیست.');
                if($this->db->query('SELECT id FROM reception_statement_lines WHERE payment_intent_id=? AND id<>? LIMIT 1',[$paymentIntentId,$lineId])->fetchColumn()!==false
                    || $this->db->query('SELECT id FROM reception_statement_dispute_decisions WHERE payment_intent_id=? LIMIT 1',[$paymentIntentId])->fetchColumn()!==false)
                    \abort(409,'پرداخت انتخاب‌شده قبلاً به تراکنش دیگری متصل شده است.');
            }

            if($refundObligationId!==null) {
                if($line['direction']!=='debit') \abort(409,'تراکنش ورودی بانکی نمی‌تواند به استرداد خروجی متصل شود.');
                $refund=$this->db->query(
                    "SELECT id,external_reference,amount_irr,status,paid_at,proof_reference
                     FROM booking_refund_obligations WHERE id=? AND organization_id=? FOR UPDATE",
                    [$refundObligationId,$org]
                )->fetch();
                if(!$refund || $line['account_method']!=='transfer'
                    || (string)$refund['external_reference']!==(string)$line['external_id']
                    || (int)$refund['amount_irr']!==(int)$line['amount_irr']
                    || $refund['status']!=='paid' || $refund['paid_at']===null
                    || !is_string($refund['proof_reference']) || $refund['proof_reference']==='')
                    \abort(409,'استرداد انتخاب‌شده با شناسه، مبلغ یا وضعیت این تراکنش بانکی منطبق نیست.');
                if($this->db->query('SELECT id FROM reception_statement_lines WHERE refund_obligation_id=? AND id<>? LIMIT 1',[$refundObligationId,$lineId])->fetchColumn()!==false
                    || $this->db->query('SELECT id FROM reception_statement_dispute_decisions WHERE refund_obligation_id=? LIMIT 1',[$refundObligationId])->fetchColumn()!==false)
                    \abort(409,'استرداد انتخاب‌شده قبلاً به تراکنش دیگری یا تصمیم دستی متصل شده است.');
            }

            $newStatus=($receiptId!==null || $paymentIntentId!==null || $refundObligationId!==null)?'matched':'unmatched';
            $this->db->query(
                'INSERT INTO reception_statement_match_revisions
                 (statement_line_id,previous_receipt_id,previous_payment_intent_id,previous_refund_obligation_id,
                  new_receipt_id,new_payment_intent_id,new_refund_obligation_id,
                  previous_match_status,previous_matched_by,previous_matched_at,new_match_status,reason,evidence_reference,changed_by,changed_at)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$lineId,$line['receipt_id'],$line['payment_intent_id'],$line['refund_obligation_id'],
                    $receiptId,$paymentIntentId,$refundObligationId,
                    $line['match_status'],$line['matched_by'],$line['matched_at'],$newStatus,$reason,$evidence,(int)$manager['id'],gmdate('Y-m-d H:i:s')]
            );
            $revisionId=(int)$pdo->lastInsertId();
            $this->db->query(
                'UPDATE reception_statement_lines SET receipt_id=?,payment_intent_id=?,refund_obligation_id=?,match_status=?,
                 matched_by=?,matched_at=? WHERE id=?',
                [$receiptId,$paymentIntentId,$refundObligationId,$newStatus,$newStatus==='matched'?(int)$manager['id']:null,
                    $newStatus==='matched'?gmdate('Y-m-d H:i:s'):null,$lineId]
            );
            \audit('reception.statement_match_revision',$org,[
                'statement_line_id'=>$lineId,'revision_id'=>$revisionId,
                'previous_receipt_id'=>$line['receipt_id'],'previous_payment_intent_id'=>$line['payment_intent_id'],
                'previous_refund_obligation_id'=>$line['refund_obligation_id'],
                'new_receipt_id'=>$receiptId,'new_payment_intent_id'=>$paymentIntentId,
                'new_refund_obligation_id'=>$refundObligationId,
                'match_status'=>$newStatus
            ],$this->db);
            $pdo->commit();
            return ['revision_id'=>$revisionId,'statement_line_id'=>$lineId,'match_status'=>$newStatus,
                'receipt_id'=>$receiptId,'payment_intent_id'=>$paymentIntentId,'refund_obligation_id'=>$refundObligationId];
        } catch(Throwable $error) {
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
