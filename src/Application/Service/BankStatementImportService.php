<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Untrusted bank/POS statement CSV ingestion, with strictly exact matching.
 * A statement is operator-supplied evidence, not proof via a bank API.
 */
final class BankStatementImportService
{
    private const MAX_BYTES=2097152;
    private const MAX_LINES=5000;

    public function __construct(private readonly Database $db) {}

    /** @return array{import_id:int,inserted:int,matched:int,ambiguous:int,unmatched:int} */
    public function ingest(int $org,int $account,string $content,string $source): array
    {
        $manager=\requireManage($org,$this->db);
        if($account<1 || !is_string($source) || trim($source)==='' || strlen($source)>128 ||
            !preg_match('//u',$source) || $content==='' || strlen($content)>self::MAX_BYTES ||
            str_contains($content,"\0")) {
            \abort(422,'فایل صورت‌حساب یا نام منبع معتبر نیست.');
        }
        // RFC-4180 compatible CSV with a fixed, documented 4-column header.
        // No network access, no XLS macros, no bank-specific reinterpretation.
        $stream=fopen('php://temp/maxmemory:2097152','w+');
        if($stream===false) \abort(500,'خطا در خواندن صورت‌حساب.');
        fwrite($stream,preg_replace('/^\xEF\xBB\xBF/','',$content));
        rewind($stream);
        $records=[];
        $seenReferences=[];
        try {
            $header=fgetcsv($stream,0,',','"','');
            if($header!==['external_id','amount_irr','posted_at','description']) {
                \abort(422,'ستون‌های CSV باید external_id,amount_irr,posted_at,description باشند.');
            }
            $line=1;
            while(($columns=fgetcsv($stream,0,',','"',''))!==false) {
                if($columns===[null]) continue;
                $line++;
                if($line>self::MAX_LINES+1 || count($columns)!==4) \abort(422,'تعداد یا ساختار ردیف‌ها معتبر نیست.');
                [$external,$value,$posted,$description]=$columns;
                if(!is_string($external) || !preg_match('/^[A-Za-z0-9._:\/-]{1,128}$/D',$external)
                   || !preg_match('/^-?[1-9][0-9]{0,15}$/D',(string)$value)
                   || !is_string($description) || strlen($description)>500 || !preg_match('//u',$description)
                   || !is_string($posted) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$posted)) {
                    \abort(422,'داده یکی از سطرهای صورت‌حساب معتبر نیست.');
                }
                $dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$posted,new DateTimeZone('UTC'));
                if($dt===false || $dt->format('Y-m-d H:i:s')!==$posted) \abort(422,'تاریخ UTC معتبر نیست.');
                // MySQL account references use a case-insensitive collation.
                // Reject those duplicates before opening a transaction.
                $referenceKey=strtolower($external);
                if(isset($seenReferences[$referenceKey])) \abort(422,'شناسه تراکنش در فایل تکراری است.');
                $seenReferences[$referenceKey]=true;
                $records[]=[$line,$external,abs((int)$value),(str_starts_with((string)$value,'-')?'debit':'credit'),$posted,$description];
            }
            if(!$records) \abort(422,'فایل صورت‌حساب بدون تراکنش است.');
        }finally{
            fclose($stream);
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try{
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $accountRow=$this->db->query(
                "SELECT id,method FROM reception_payment_accounts WHERE id=? AND organization_id=? FOR UPDATE",
                [$account,$org]
            )->fetch();
            if(!$accountRow) \abort(404,'حساب مقصد برای این واحد یافت نشد.');
            // Batch index lookups: at most 25 queries for a 5,000-line file,
            // not one SELECT per line. The org/account row locks serialize
            // concurrent imports while unique DB indexes remain authoritative.
            $batches=array_chunk($records,200);
            foreach($batches as $batch){
                $references=array_column($batch,1);
                $placeholders=implode(',',array_fill(0,count($references),'?'));
                $existing=$this->db->query(
                    'SELECT external_id FROM reception_statement_lines WHERE account_id=? AND external_id IN ('.$placeholders.') LIMIT 1',
                    array_merge([$account],$references)
                )->fetchColumn();
                if($existing!==false) \abort(409,'شناسه تراکنش قبلاً وارد شده است.');
            }
            $sha=hash('sha256',$content);
            if($this->db->query('SELECT id FROM reception_statement_imports WHERE organization_id=? AND account_id=? AND file_sha256=?',
                [$org,$account,$sha])->fetchColumn()!==false) \abort(409,'این فایل قبلاً وارد شده است.');

            // A statement is independent evidence, not bank API verification.
            // Exact matches may target an independently accepted POS/transfer
            // receipt or a previously verified gateway payment on a bank account.
            // Combine both candidate sets before deciding so cross-ledger
            // collisions remain ambiguous instead of silently choosing one.
            $candidateGroups=[];
            $directions=[];
            foreach($records as $record){$directions[strtolower((string)$record[1])]=(string)$record[3];}
            foreach($batches as $batch){
                $references=array_column($batch,1);
                $placeholders=implode(',',array_fill(0,count($references),'?'));
                $receiptCandidates=$this->db->query(
                    "SELECT r.transaction_reference AS reference_id,r.amount_irr,
                            COUNT(*) AS candidate_count,MIN(r.id) AS receipt_id
                     FROM reception_receipts r
                     JOIN bookings b ON b.id=r.booking_id
                     JOIN slots s ON s.id=b.slot_id
                     JOIN reception_receipt_reviews v ON v.receipt_id=r.id AND v.decision='accepted'
                     WHERE s.organization_id=? AND r.account_id=? AND r.method=?
                       AND r.transaction_reference IN (".$placeholders.")
                       AND NOT EXISTS(SELECT 1 FROM reception_receipt_corrections c WHERE c.receipt_id=r.id)
                       AND NOT EXISTS(SELECT 1 FROM reception_statement_lines m WHERE m.receipt_id=r.id)
                       AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d WHERE d.receipt_id=r.id)
                     GROUP BY r.transaction_reference,r.amount_irr",
                    array_merge([$org,$account,$accountRow['method']],$references)
                )->fetchAll();
                foreach($receiptCandidates as $candidate){
                    $key=strtolower((string)$candidate['reference_id']);
                    if(($directions[$key]??'credit')!=='credit') continue;
                    $amount=(string)$candidate['amount_irr'];
                    $candidateGroups[$key][$amount]['receipt_count']=(int)$candidate['candidate_count'];
                    $candidateGroups[$key][$amount]['receipt_id']=(int)$candidate['receipt_id'];
                }
                if($accountRow['method']==='transfer'){
                    // Outbound refunds are reconciled only after finance has
                    // recorded the completed transfer and independent proof.
                    $refundCandidates=$this->db->query(
                        "SELECT o.external_reference AS reference_id,o.amount_irr,
                                COUNT(*) AS candidate_count,MIN(o.id) AS refund_obligation_id
                         FROM booking_refund_obligations o
                         WHERE o.organization_id=? AND o.external_reference IN (".$placeholders.")
                           AND o.status='paid' AND o.paid_at IS NOT NULL
                           AND o.proof_reference IS NOT NULL AND o.proof_reference<>''
                           AND NOT EXISTS(SELECT 1 FROM reception_statement_lines m WHERE m.refund_obligation_id=o.id)
                           AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d WHERE d.refund_obligation_id=o.id)
                         GROUP BY o.external_reference,o.amount_irr",
                        array_merge([$org],$references)
                    )->fetchAll();
                    foreach($refundCandidates as $candidate){
                        $key=strtolower((string)$candidate['reference_id']);
                        if(($directions[$key]??'credit')!=='debit') continue;
                        $amount=(string)$candidate['amount_irr'];
                        $candidateGroups[$key][$amount]['refund_count']=(int)$candidate['candidate_count'];
                        $candidateGroups[$key][$amount]['refund_obligation_id']=(int)$candidate['refund_obligation_id'];
                    }
                    $paymentCandidates=$this->db->query(
                        "SELECT p.provider_reference AS reference_id,p.payable_irr AS amount_irr,
                                COUNT(*) AS candidate_count,MIN(p.id) AS payment_intent_id
                         FROM booking_payment_intents p
                         WHERE p.organization_id=? AND p.provider_reference IN (".$placeholders.")
                           AND p.provider_reference IS NOT NULL AND p.paid_at IS NOT NULL
                           AND p.status IN ('paid','review','refunded')
                           AND NOT EXISTS(SELECT 1 FROM reception_statement_lines m WHERE m.payment_intent_id=p.id)
                           AND NOT EXISTS(SELECT 1 FROM reception_statement_dispute_decisions d WHERE d.payment_intent_id=p.id)
                         GROUP BY p.provider_reference,p.payable_irr",
                        array_merge([$org],$references)
                    )->fetchAll();
                    foreach($paymentCandidates as $candidate){
                        $key=strtolower((string)$candidate['reference_id']);
                        if(($directions[$key]??'credit')!=='credit') continue;
                        $amount=(string)$candidate['amount_irr'];
                        $candidateGroups[$key][$amount]['payment_count']=(int)$candidate['candidate_count'];
                        $candidateGroups[$key][$amount]['payment_intent_id']=(int)$candidate['payment_intent_id'];
                    }
                }
            }
            $matches=[];
            foreach($candidateGroups as $reference=>$amountGroups){
                foreach($amountGroups as $amount=>$group){
                    $receiptCount=(int)($group['receipt_count']??0);
                    $paymentCount=(int)($group['payment_count']??0);
                    $refundCount=(int)($group['refund_count']??0);
                    $total=$receiptCount+$paymentCount+$refundCount;
                    $matches[$reference][$amount]=[
                        'candidate_count'=>$total,
                        'receipt_id'=>$total===1&&$receiptCount===1?$group['receipt_id']:null,
                        'payment_intent_id'=>$total===1&&$paymentCount===1?$group['payment_intent_id']:null,
                        'refund_obligation_id'=>$total===1&&$refundCount===1?$group['refund_obligation_id']:null,
                    ];
                }
            }

            $this->db->query(
                'INSERT INTO reception_statement_imports(organization_id,account_id,source_label,file_sha256,line_count,imported_by) VALUES(?,?,?,?,?,?)',
                [$org,$account,trim($source),$sha,count($records),$manager['id']]
            );
            $import=(int)$pdo->lastInsertId();
            $stats=['import_id'=>$import,'inserted'=>0,'matched'=>0,'ambiguous'=>0,'unmatched'=>0];
            // Insert at most 100 records at a time (1,100 bound parameters);
            // the enclosing transaction still rolls the *entire* file back.
            foreach(array_chunk($records,100) as $batch){
                $values=[];
                $tuples=[];
                foreach($batch as $record){
                    [$lineNo,$reference,$amount,$direction,$posted,$description]=$record;
                    $candidate=$matches[strtolower($reference)][(string)$amount]??null;
                    $count=$candidate===null?0:(int)$candidate['candidate_count'];
                    $status=$count>1?'ambiguous':($count===1?'matched':'unmatched');
                    $receipt=$status==='matched'&&isset($candidate['receipt_id'])?(int)$candidate['receipt_id']:null;
                    $paymentIntent=$status==='matched'&&isset($candidate['payment_intent_id'])?(int)$candidate['payment_intent_id']:null;
                    $refundObligation=$status==='matched'&&isset($candidate['refund_obligation_id'])?(int)$candidate['refund_obligation_id']:null;
                    $matched=$receipt!==null||$paymentIntent!==null||$refundObligation!==null;
                    $tuples[]='('.implode(',',array_fill(0,14,'?')).')';
                    array_push($values,$import,$account,$lineNo,$reference,$amount,$direction,$posted,$description,
                        $receipt,$paymentIntent,$refundObligation,$status,$matched?$manager['id']:null,
                        $matched?gmdate('Y-m-d H:i:s'):null);
                    $stats['inserted']++;
                    $stats[$status]++;
                }
                $this->db->query(
                    'INSERT INTO reception_statement_lines(import_id,account_id,line_number,external_id,amount_irr,direction,posted_at,description,receipt_id,payment_intent_id,refund_obligation_id,match_status,matched_by,matched_at) VALUES '.
                    implode(',',$tuples),$values
                );
            }
            \audit('reception.statement_import',$org,['import_id'=>$import,'account_id'=>$account,
                'inserted'=>$stats['inserted'],'matched'=>$stats['matched'],'ambiguous'=>$stats['ambiguous']],$this->db);
            $pdo->commit();
            return $stats;
        }catch(Throwable $e){
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }

    public function lines(int $org,int $limit=100): array
    {
        \requireManage($org,$this->db);
        $limit=max(1,min(250,$limit));
        return $this->db->query(
            "SELECT x.id,x.external_id,x.amount_irr,x.direction,x.posted_at,x.match_status,x.receipt_id,x.payment_intent_id,x.refund_obligation_id,
                    a.label AS account_label,i.source_label,i.imported_at
             FROM reception_statement_lines x
             JOIN reception_statement_imports i ON i.id=x.import_id
             JOIN reception_payment_accounts a ON a.id=x.account_id
             WHERE i.organization_id=? AND a.organization_id=?
             ORDER BY x.id DESC LIMIT ".$limit,[$org,$org]
        )->fetchAll();
    }
}
