<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function autoReconcileCheck(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException('Bank statement auto-reconciliation: '.$label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$org=0;$users=[];$accounts=[];$slots=[];$bookings=[];$receipts=[];$payments=[];$obligations=[];$imports=[];
try {
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',
        ['Auto reconciliation '.$suffix,'auto-reconcile-'.$suffix]);
    $org=(int)$pdo->lastInsertId();

    foreach(['manager','reviewer','arbiter','cashier','customer'] as $name) {
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['auto-'.$name.'-'.$suffix,'Auto',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reviewer','arbiter'] as $name) {
        query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
            [$users[$name],$org]);
    }
    $login=static function(int $id):void {
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['manager']);

    foreach(['pos'=>'pos','transfer'=>'transfer'] as $key=>$method) {
        query('INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,?,?,?)',
            [$org,$method,'Auto '.$key.' '.$suffix,'auto-'.$key.'-'.$suffix]);
        $accounts[$key]=(int)$pdo->lastInsertId();
    }

    $date=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
        [$org,$date,'09:00','09:30',100000]);
    $slots[]=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
        [$slots[0],$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
    $bookings[]=(int)$pdo->lastInsertId();
    query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by)
        VALUES(?,'arrived',100000,?)",[$bookings[0],$users['cashier']]);

    $csv=static function(array $rows):string {
        $stream=fopen('php://temp','w+');
        fputcsv($stream,['external_id','amount_irr','posted_at','description']);
        foreach($rows as $row) fputcsv($stream,$row);
        rewind($stream);
        $content=stream_get_contents($stream);
        fclose($stream);
        return (string)$content;
    };
    $today=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $posReference='late-pos-'.$suffix;
    $paymentReference='late-payment-'.$suffix;
    $refundReference='late-refund-'.$suffix;
    $ambiguousReference='late-ambiguous-'.$suffix;

    $importService=new \Queue\Service\BankStatementImportService(new \Queue\Infrastructure\Database($pdo));
    $posImport=$importService->ingest($org,$accounts['pos'],
        $csv([[$posReference,42000,$today,'Receipt recorded after import']]),'Auto POS '.$suffix);
    $imports[]=$posImport['import_id'];
    $paymentImport=$importService->ingest($org,$accounts['transfer'],
        $csv([[$paymentReference,45000,$today,'Payment verified after import'],
              [$refundReference,-10000,$today,'Refund paid after import']]),'Auto bank '.$suffix);
    $imports[]=$paymentImport['import_id'];
    $ambiguousImport=$importService->ingest($org,$accounts['transfer'],
        $csv([[$ambiguousReference,9000,$today,'Ambiguous receipt candidates']]),'Auto ambiguous '.$suffix);
    $imports[]=$ambiguousImport['import_id'];
    autoReconcileCheck($posImport['unmatched']===1 && $paymentImport['unmatched']===2
        && $ambiguousImport['unmatched']===1,'statement lines imported before matching records remain pending');

    query("INSERT INTO reception_receipts
        (booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token)
        VALUES(?,'pos',?,42000,?,UTC_TIMESTAMP(),?,?)",
        [$bookings[0],$accounts['pos'],$posReference,$users['cashier'],bin2hex(random_bytes(32))]);
    $receipts[]=(int)$pdo->lastInsertId();
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
        VALUES(?,'accepted',?,'Independent receipt review','auto-proof')",
        [$receipts[0],$users['reviewer']]);

    $paymentToken=bin2hex(random_bytes(32));
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,
         merchant_snapshot,total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal','test-merchant',45000,100,45000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [$paymentToken,$org,$users['customer'],$slots[0],$bookings[0],$org,$paymentReference]);
    $payments[]=(int)$pdo->lastInsertId();

    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
        VALUES(?,?,?,10000,'booking_cancellation','paid',?,'var/private/refund-proofs/fixture-proof.pdf',UTC_TIMESTAMP())",
        [$payments[0],$bookings[0],$org,$refundReference]);
    $obligations[]=(int)$pdo->lastInsertId();

    // A transfer receipt and a verified gateway payment with the same
    // exact reference/amount are two distinct ledger candidates.
    query("INSERT INTO reception_receipts
        (booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token)
        VALUES(?,'transfer',?,9000,?,UTC_TIMESTAMP(),?,?)",
        [$bookings[0],$accounts['transfer'],$ambiguousReference,$users['cashier'],bin2hex(random_bytes(32))]);
    $ambiguousReceipt=(int)$pdo->lastInsertId();
    $receipts[]=$ambiguousReceipt;
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
        VALUES(?,'accepted',?,'Independent duplicate review','auto-ambiguous-proof')",
        [$ambiguousReceipt,$users['reviewer']]);

    $ambiguousPaymentToken=bin2hex(random_bytes(32));
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,
         merchant_snapshot,total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal','test-merchant',9000,100,9000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [$ambiguousPaymentToken,$org,$users['customer'],$slots[0],$bookings[0],$org,$ambiguousReference]);
    $payments[]=(int)$pdo->lastInsertId();

    $worker=new \Queue\Service\BankStatementAutoReconciliationService(new \Queue\Infrastructure\Database($pdo));
    $stats=$worker->run();
    autoReconcileCheck($stats['matched']>=3 && $stats['ambiguous']>=1,
        'worker automatically resolves later receipt, verified payment and evidenced refund while retaining ambiguity');

    $posLine=query('SELECT receipt_id,payment_intent_id,refund_obligation_id,match_status,matched_by,matched_at,auto_reconciled_at
        FROM reception_statement_lines WHERE import_id=?',[$posImport['import_id']])->fetch();
    autoReconcileCheck((int)$posLine['receipt_id']===$receipts[0] && $posLine['payment_intent_id']===null
        && $posLine['refund_obligation_id']===null && $posLine['match_status']==='matched'
        && $posLine['matched_by']===null && $posLine['matched_at']!==null && $posLine['auto_reconciled_at']!==null,
        'background match uses the correct typed target and records a system actor');

    $paymentLine=query('SELECT payment_intent_id,refund_obligation_id,match_status
        FROM reception_statement_lines WHERE import_id=? ORDER BY id',[$paymentImport['import_id']])->fetchAll();
    autoReconcileCheck(count($paymentLine)===2 && (int)$paymentLine[0]['payment_intent_id']===$payments[0]
        && $paymentLine[0]['refund_obligation_id']===null && $paymentLine[0]['match_status']==='matched'
        && $paymentLine[1]['payment_intent_id']===null && (int)$paymentLine[1]['refund_obligation_id']===$obligations[0]
        && $paymentLine[1]['match_status']==='matched',
        'worker respects credit/debit direction for payment and refund');

    $ambiguousLine=query('SELECT match_status,receipt_id FROM reception_statement_lines WHERE import_id=?',
        [$ambiguousImport['import_id']])->fetch();
    autoReconcileCheck($ambiguousLine['match_status']==='ambiguous' && $ambiguousLine['receipt_id']===null,
        'multiple exact candidates remain unresolved');

    // A deliberate manager unlink must not be silently undone by the worker.
    $posLineId=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$posImport['import_id']])->fetchColumn();
    $login($users['arbiter']);
    (new \Queue\Service\BankStatementMatchRevisionService(new \Queue\Infrastructure\Database($pdo)))
        ->revise($org,$posLineId,null,null,'Manager intentionally removed the match','manual-unlink-proof');
    $worker->run();
    $afterManualUnlink=query('SELECT receipt_id,match_status FROM reception_statement_lines WHERE id=?',[$posLineId])->fetch();
    autoReconcileCheck($afterManualUnlink['receipt_id']===null && $afterManualUnlink['match_status']==='unmatched',
        'automatic retry never overrides an explicit manager revision');

    echo "Bank statement delayed auto-reconciliation, ambiguity, direction and manual override checks passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($imports as $id) {
        query('DELETE FROM reception_statement_dispute_revisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_match_revisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_dispute_decisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_lines WHERE import_id=?',[$id]);
        query('DELETE FROM reception_statement_imports WHERE id=?',[$id]);
    }
    foreach($obligations as $id) query('DELETE FROM booking_refund_obligations WHERE id=?',[$id]);
    foreach($payments as $id) query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
    foreach($receipts as $id) {
        query('DELETE FROM reception_receipt_reviews WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipts WHERE id=?',[$id]);
    }
    foreach($bookings as $id) {
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($slots as $id) query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($accounts as $id) query('DELETE FROM reception_payment_accounts WHERE id=?',[$id]);
    if($org>0) {
        query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
        query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
    foreach($users as $id) query('DELETE FROM users WHERE id=?',[$id]);
}
