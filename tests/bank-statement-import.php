<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function bankCheck(bool $valid,string $label): void
{
    if(!$valid) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$accounts=[];$slots=[];$bookings=[];$receipts=[];$payments=[];
$imports=[];$obligations=[];
try{
    foreach(['mine','foreign'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Statement '.$name,'statement-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','customer'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['statement-'.$name.'-'.$suffix,'Statement',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['mine']]);
    $login=static function(int $id):void{
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['manager']);
    $day=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['mine','foreign'] as $name){
        query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'pos',?,?)",
            [$orgs[$name],'POS '.$name,'statement-terminal-'.$name.'-'.$suffix]);
        $accounts[$name]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'transfer',?,?)",
        [$orgs['mine'],'Bank transfer account','IR123456789012345678901234']);
    $accounts['gateway']=(int)$pdo->lastInsertId();
    foreach(['mine','foreign'] as $name){
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$orgs[$name],$day,'09:00','09:30',120000]);
        $slots[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$name],$users['customer'],120000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$name]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',120000,?)",
            [$bookings[$name],$users['manager']]);
    }
    $makeReceipt=static function(string $key,string $org,int $amount)
        use ($pdo,&$receipts,$accounts,$bookings,$users,$suffix):void{
        query("INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token)
               VALUES(?,'pos',?,?,?,UTC_TIMESTAMP(),?,?)",
            [$bookings[$org],$accounts[$org],$amount,'bank-'.$key.'-'.$suffix,
             $users['manager'],bin2hex(random_bytes(32))]);
        $receipts[$key]=(int)$pdo->lastInsertId();
    };
    $makeReceipt('matched','mine',30000);
    $makeReceipt('pending','mine',18000);
    $makeReceipt('corrected','mine',25000);
    $makeReceipt('rejected','mine',15000);
    $makeReceipt('foreign','foreign',60000);
    query('INSERT INTO reception_receipt_corrections(receipt_id,amount_irr,reason,request_token,requested_by,approved_by) VALUES(?,?,?,?,?,?)',
        [$receipts['corrected'],5000,'Correction',bin2hex(random_bytes(32)),$users['manager'],$users['manager']]);
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason) VALUES(?,'rejected',?,'Missing evidence')",
        [$receipts['rejected'],$users['manager']]);
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,evidence_reference,reason) VALUES(?,'accepted',?,'manual-proof','Manual internal review')",
        [$receipts['matched'],$users['manager']]);

    $service=new \Queue\Service\BankStatementImportService(new \Queue\Infrastructure\Database($pdo));
    $csv=static fn(array $rows):string=>"external_id,amount_irr,posted_at,description\n".
        implode('',array_map(static fn(array $row):string=>implode(',',$row)."\n",$rows));
    $today=gmdate('Y-m-d H:i:s');
    $content=$csv([
        ['bank-matched-'.$suffix,30000,$today,'Cleared externally'],
        ['bank-corrected-'.$suffix,25000,$today,'Needs review'],
        ['bank-rejected-'.$suffix,15000,$today,'Rejected internally'],
        ['bank-pending-'.$suffix,18000,$today,'Not independently reviewed'],
        ['unknown-'.$suffix,12000,$today,'Unmatched']
    ]);
    $result=$service->ingest($orgs['mine'],$accounts['mine'],$content,'POS report');
    $imports[]=$result['import_id'];
    bankCheck($result['inserted']===5 && $result['matched']===1 && $result['unmatched']===4,
        'only independently accepted exact receipt is linked; pending, corrected and rejected remain unmatched');
    $lines=$service->lines($orgs['mine']);
    bankCheck(count($lines)===5 && count(array_filter($lines,static fn($r):bool=>$r['match_status']==='matched'))===1,
        'tenant-scoped history exposes one match');
    bankCheck((int)query('SELECT receipt_id FROM reception_statement_lines WHERE import_id=? AND match_status=?',
        [$result['import_id'],'matched'])->fetchColumn()===$receipts['matched'],
        'linked receipt is correct');
    bankCheck((string)query('SELECT decision FROM reception_receipt_reviews WHERE receipt_id=?',
        [$receipts['matched']])->fetchColumn()==='accepted',
        'import does not change original manual review');

    $gatewayReference='gateway-'.$suffix;
    $gatewayToken=bin2hex(random_bytes(32));
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,
         merchant_snapshot,total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal','test-merchant',45000,100,45000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [$gatewayToken,$orgs['mine'],$users['customer'],$slots['mine'],$bookings['mine'],$orgs['mine'],$gatewayReference]);
    $payments[]=(int)$pdo->lastInsertId();
    $gatewayResult=$service->ingest($orgs['mine'],$accounts['gateway'],
        $csv([[$gatewayReference,45000,$today,'Verified gateway payment']]),'Bank account statement');
    $imports[]=$gatewayResult['import_id'];
    bankCheck($gatewayResult['matched']===1 && $gatewayResult['unmatched']===0,
        'verified online payment is automatically matched by exact provider reference and amount');
    $gatewayLine=query('SELECT receipt_id,payment_intent_id,match_status FROM reception_statement_lines WHERE import_id=?',
        [$gatewayResult['import_id']])->fetch();
    bankCheck($gatewayLine['receipt_id']===null && (int)$gatewayLine['payment_intent_id']===$payments[0]
        && $gatewayLine['match_status']==='matched',
        'gateway statement line links to the verified payment intent without changing receipt records');

    // A completed, evidenced outbound refund is also an exact automatic
    // reconciliation target on a transfer account.
    $refundReference='refund-'.$suffix;
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
        VALUES(?,?,?,15000,'booking_cancellation','paid',?,'var/private/refund-proofs/fixture-proof.pdf',UTC_TIMESTAMP())",
        [$payments[0],$bookings['mine'],$orgs['mine'],$refundReference]);
    $obligations[]=(int)$pdo->lastInsertId();
    $refundResult=$service->ingest($orgs['mine'],$accounts['gateway'],
        $csv([[$refundReference,-15000,$today,'Completed outbound refund']]),'Bank account refund statement');
    $imports[]=$refundResult['import_id'];
    bankCheck($refundResult['matched']===1 && $refundResult['unmatched']===0,
        'completed outbound refund is automatically matched by exact reference and amount');
    $refundLine=query('SELECT receipt_id,payment_intent_id,refund_obligation_id,direction,match_status
        FROM reception_statement_lines WHERE import_id=?',[$refundResult['import_id']])->fetch();
    bankCheck($refundLine['receipt_id']===null && $refundLine['payment_intent_id']===null
        && (int)$refundLine['refund_obligation_id']===$obligations[0] && $refundLine['direction']==='debit' && $refundLine['match_status']==='matched',
        'outbound refund has its own typed reconciliation target');

    // A refund reference on an incoming/credit line must never be treated as an outbound payment.
    $creditRefundReference='refund-credit-'.$suffix;
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
        VALUES(?,?,?,9000,'booking_cancellation','paid',?,'var/private/refund-proofs/fixture-proof.pdf',UTC_TIMESTAMP())",
        [$payments[0],$bookings['mine'],$orgs['mine'],$creditRefundReference]);
    $obligations[]=(int)$pdo->lastInsertId();
    $wrongDirection=$service->ingest($orgs['mine'],$accounts['gateway'],
        $csv([[$creditRefundReference,9000,$today,'Incoming line with refund reference']]),'Wrong direction fixture');
    $imports[]=$wrongDirection['import_id'];
    bankCheck($wrongDirection['matched']===0 && $wrongDirection['unmatched']===1,
        'incoming credit line is not matched to an outbound refund');
    $wrongDirectionLine=query('SELECT direction,refund_obligation_id,match_status FROM reception_statement_lines WHERE import_id=?',
        [$wrongDirection['import_id']])->fetch();
    bankCheck($wrongDirectionLine['direction']==='credit' && $wrongDirectionLine['refund_obligation_id']===null
        && $wrongDirectionLine['match_status']==='unmatched',
        'direction mismatch leaves the refund candidate unlinked');

    $repeat=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],$content,'Repeat file');}
    catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    bankCheck($repeat,'same file cannot be uploaded again');
    $repeatIdentifier=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        $csv([['bank-matched-'.$suffix,30000,$today,'Different file']]),'Repeat reference');}
    catch(RuntimeException $e){$repeatIdentifier=$e->getCode()===409;}
    bankCheck($repeatIdentifier,'repeated external id in different file is prohibited');
    $bad=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        $csv([['bad-'.$suffix,'0',$today,'Invalid zero amount']]),'Bad file');}
    catch(RuntimeException $e){$bad=$e->getCode()===422;}
    bankCheck($bad,'zero amount rejected');
    $badDate=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        $csv([['bad-date-'.$suffix,55,'2026-02-30 14:00:00','Impossible date']]),'Bad date');}
    catch(RuntimeException $e){$badDate=$e->getCode()===422;}
    bankCheck($badDate,'nonexistent calendar date rejected');
    $badHeaders=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        "external_id,amount,posted_at,description\nABC,500,$today,Incomplete\n",'Invalid header');}
    catch(RuntimeException $e){$badHeaders=$e->getCode()===422;}
    bankCheck($badHeaders,'incorrect column header rejected');
    $caseDuplicate=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        $csv([['Case-'.$suffix,100,$today,'one'],['case-'.$suffix,101,$today,'two']]),'Case collision');}
    catch(RuntimeException $e){$caseDuplicate=$e->getCode()===422;}
    bankCheck($caseDuplicate,'case-insensitive duplicate references rejected before write');

    // Exercise both 200-key lookup batches and three 100-row bulk INSERTs.
    $bulk=[];
    for($i=0;$i<220;$i++){
        $bulk[]=['bulk-'.$i.'-'.$suffix,1000+$i,$today,'Batch check'];
    }
    $bulkResult=$service->ingest($orgs['mine'],$accounts['mine'],$csv($bulk),'Chunked statement');
    $imports[]=$bulkResult['import_id'];
    bankCheck($bulkResult['inserted']===220 && $bulkResult['matched']===0
        && $bulkResult['unmatched']===220,'multi-chunk import is complete and unmatched');
    bankCheck((int)query('SELECT COUNT(*) FROM reception_statement_lines WHERE import_id=?',
        [$bulkResult['import_id']])->fetchColumn()===220,'all bulk rows persisted once');
    $cross=false;
    try{$service->ingest($orgs['mine'],$accounts['foreign'],
        $csv([['cross-'.$suffix,500,$today,'Other account']]),'Foreign');}
    catch(RuntimeException $e){$cross=$e->getCode()===404;}
    bankCheck($cross,'foreign organization account access prohibited');
    $login($users['customer']);
    $denied=false;
    try{$service->ingest($orgs['mine'],$accounts['mine'],
        $csv([['noaccess-'.$suffix,500,$today,'Unauthorized']]),'Not manager');}
    catch(RuntimeException $e){$denied=$e->getCode()===403;}
    bankCheck($denied,'non-manager cannot upload bank statement');
    bankCheck((int)query('SELECT COUNT(*) FROM reception_statement_imports WHERE organization_id=?',[$orgs['mine']])->fetchColumn()===5,
        'rejected batches leave no partial import');

    echo "Bank statement import, exact match, duplicate, validation and tenant checks passed\n";
}finally{
    $_SESSION=$previousSession;
    foreach($imports as $id){
        query('DELETE FROM reception_statement_lines WHERE import_id=?',[$id]);
        query('DELETE FROM reception_statement_imports WHERE id=?',[$id]);
    }
    foreach($obligations as $id)query('DELETE FROM booking_refund_obligations WHERE id=?',[$id]);
    foreach($payments as $id)query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
    foreach($receipts as $id){
        query('DELETE FROM reception_receipt_reviews WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipt_corrections WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipts WHERE id=?',[$id]);
    }
    foreach($bookings as $id){
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($accounts as $id)query('DELETE FROM reception_payment_accounts WHERE id=?',[$id]);
    query('DELETE FROM organization_users WHERE organization_id=?',[$orgs['mine']]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
