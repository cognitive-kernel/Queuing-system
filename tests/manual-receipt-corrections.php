<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function correctionAssert(bool $ok,string $description): void
{
    if(!$ok) throw new RuntimeException($description);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$slots=[];$bookings=[];$receipts=[];
$linkedAccounts=[];$linkedImports=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Correction '.$name,'correction-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','customer','other-manager'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['correction-'.$name.'-'.$suffix,'Correction',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['mine']]);
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['other-manager'],$orgs['other']]);
    $login=static function(int $id):void{
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['manager']);
    $day=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['mine','other'] as $name){
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$orgs[$name],$day,'09:00','09:30',100000]);
        $slots[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$name],$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$name]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',100000,?)",
            [$bookings[$name],$users['manager']]);
        query("INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,paid_at,actor_id,request_token) VALUES(?,'cash',NULL,?,UTC_TIMESTAMP(),?,?)",
            [$bookings[$name],60000,$users['manager'],bin2hex(random_bytes(32))]);
        $receipts[$name]=(int)$pdo->lastInsertId();
    }
    $service=new \Queue\Service\ManualReceiptCorrectionService(new \Queue\Infrastructure\Database($pdo));
    $reception=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database($pdo));
    $balance=$reception->balance($bookings['mine'],100000);
    correctionAssert($balance['received_irr']===60000 && $balance['balance_irr']===40000,
        'original collection affects settlement');
    $token=bin2hex(random_bytes(32));
    $service->correct($orgs['mine'],$receipts['mine'],
        ['amount'=>'15000','reason'=>'Mistaken input','request_token'=>$token]);
    correctionAssert((int)query('SELECT amount_irr FROM reception_receipts WHERE id=?',[$receipts['mine']])->fetchColumn()===60000,
        'original collection row remains unchanged');
    correctionAssert((int)query('SELECT COUNT(*) FROM reception_receipt_corrections WHERE receipt_id=?',[$receipts['mine']])->fetchColumn()===1,
        'one append-only correction inserted');
    $balance=$reception->balance($bookings['mine'],100000);
    correctionAssert($balance['received_irr']===45000 && $balance['balance_irr']===55000,
        'net corrected collections used for outstanding balance');
    $history=$service->history($orgs['mine'],$bookings['mine']);
    correctionAssert(count($history)===1 && (int)$history[0]['net_irr']===45000,
        'manager history exposes net corrected amount');

    $repeat=false;
    try{$service->correct($orgs['mine'],$receipts['mine'],
        ['amount'=>'15000','reason'=>'Replay','request_token'=>$token]);}
    catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    correctionAssert($repeat,'correction token prevents retry');
    $excess=false;
    try{$service->correct($orgs['mine'],$receipts['mine'],
        ['amount'=>'45001','reason'=>'Too much','request_token'=>bin2hex(random_bytes(32))]);}
    catch(RuntimeException $e){$excess=$e->getCode()===422;}
    correctionAssert($excess,'cumulative correction cannot exceed original amount');

    $foreign=false;
    try{$service->correct($orgs['mine'],$receipts['other'],
        ['amount'=>'1000','reason'=>'Foreign receipt','request_token'=>bin2hex(random_bytes(32))]);}
    catch(RuntimeException $e){$foreign=$e->getCode()===404;}
    correctionAssert($foreign,'tenant boundary protects foreign receipt');
    correctionAssert(count($service->history($orgs['mine']))===1,
        'history excludes foreign organization');

    // Fixture for previously reconciled bank lines, including a historical
    // manual dispute link. Neither link may be invalidated by a new correction.
    query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier)
           VALUES(?,'pos',?,?)",[$orgs['mine'],'Evidence POS','evidence-'.$suffix]);
    $bankAccount=(int)$pdo->lastInsertId();
    $linkedAccounts[]=$bankAccount;
    foreach(['bank-linked','dispute-linked'] as $key){
        query("INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,
               transaction_reference,paid_at,actor_id,request_token)
               VALUES(?,'pos',?,10000,?,UTC_TIMESTAMP(),?,?)",
            [$bookings['mine'],$bankAccount,'evidence-'.$key.'-'.$suffix,
             $users['manager'],bin2hex(random_bytes(32))]);
        $receipts[$key]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO reception_statement_imports(organization_id,account_id,
           source_label,file_sha256,line_count,imported_by) VALUES(?,?,?,?,?,?)',
        [$orgs['mine'],$bankAccount,'Evidence',hash('sha256','evidence-'.$suffix),2,$users['manager']]);
    $importId=(int)$pdo->lastInsertId();
    $linkedImports[]=$importId;
    query("INSERT INTO reception_statement_lines(import_id,account_id,line_number,external_id,
           amount_irr,posted_at,description,receipt_id,match_status,matched_by,matched_at)
           VALUES(?,?,2,?,10000,UTC_TIMESTAMP(),?,?,'matched',?,UTC_TIMESTAMP())",
        [$importId,$bankAccount,'match-'.$suffix,'Matched receipt',$receipts['bank-linked'],$users['manager']]);
    query("INSERT INTO reception_statement_lines(import_id,account_id,line_number,external_id,
           amount_irr,posted_at,description,match_status)
           VALUES(?,?,3,?,10000,UTC_TIMESTAMP(),?,'unmatched')",
        [$importId,$bankAccount,'dispute-'.$suffix,'Dispute review']);
    $disputeLine=(int)$pdo->lastInsertId();
    query("INSERT INTO reception_statement_dispute_decisions
           (statement_line_id,decision,receipt_id,reason,evidence_reference,decided_by)
           VALUES(?,'manual_link',?,?,?,?)",
        [$disputeLine,$receipts['dispute-linked'],'Imported historical evidence',
         'evidence-'.$suffix,$users['manager']]);
    foreach(['bank-linked','dispute-linked'] as $key){
        $frozen=false;
        try{$service->correct($orgs['mine'],$receipts[$key],[
            'amount'=>'1000','reason'=>'Invalid bank evidence correction',
            'request_token'=>bin2hex(random_bytes(32))
        ]);}catch(RuntimeException $e){$frozen=$e->getCode()===409;}
        correctionAssert($frozen,'matched or manually linked bank evidence must be frozen: '.$key);
    }
    correctionAssert((int)query(
        'SELECT COUNT(*) FROM reception_receipt_corrections WHERE receipt_id IN (?,?)',
        [$receipts['bank-linked'],$receipts['dispute-linked']])->fetchColumn()===0,
        'no correction committed to reconciled receipts');

    query("UPDATE booking_receptions SET attendance='completed' WHERE booking_id=?",[$bookings['mine']]);
    $closed=false;
    try{$service->correct($orgs['mine'],$receipts['mine'],
        ['amount'=>'1000','reason'=>'After closure','request_token'=>bin2hex(random_bytes(32))]);}
    catch(RuntimeException $e){$closed=$e->getCode()===409;}
    correctionAssert($closed,'closed booking cannot be silently corrected');

    $login($users['customer']);
    $denied=false;
    try{$service->correct($orgs['mine'],$receipts['mine'],
        ['amount'=>'1000','reason'=>'Unauthorized','request_token'=>bin2hex(random_bytes(32))]);}
    catch(RuntimeException $e){$denied=$e->getCode()===403;}
    correctionAssert($denied,'non-manager cannot correct receipt');
    echo "Manual correction history, tenant isolation, balance, replay and overcorrection checks passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($linkedImports as $id){
        query('DELETE FROM reception_statement_dispute_decisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_lines WHERE import_id=?',[$id]);
        query('DELETE FROM reception_statement_imports WHERE id=?',[$id]);
    }
    foreach($receipts as $id){
        query('DELETE FROM reception_receipt_corrections WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipts WHERE id=?',[$id]);
    }
    foreach($bookings as $id){
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($linkedAccounts as $id)query('DELETE FROM reception_payment_accounts WHERE id=?',[$id]);
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($orgs as $id){
        query('DELETE FROM organization_users WHERE organization_id=?',[$id]);
        query('DELETE FROM organizations WHERE id=?',[$id]);
    }
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
