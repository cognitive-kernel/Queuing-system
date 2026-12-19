<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function reviewAssert(bool $ok,string $label): void
{
    if(!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$slots=[];$bookings=[];$receipts=[];$accounts=[];$issued=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Review '.$name,'review-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reviewer','finance','customer'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['review-'.$name.'-'.$suffix,'Review',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reviewer'] as $name){
        query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
            [$users[$name],$orgs['mine']]);
    }
    query("INSERT INTO reception_operator_roles(organization_id,user_id,role,granted_by) VALUES(?,?,'finance',?)",
        [$orgs['mine'],$users['finance'],$users['manager']]);
    $login=static function(int $id):void{
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $day=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['mine','other'] as $name) {
        query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'pos',?,?)",
            [$orgs[$name],'POS '.$name,'device-'.$name.'-'.$suffix]);
        $accounts[$name.'-pos']=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'transfer',?,?)",
        [$orgs['mine'],'Bank transfer','iban-'.$suffix]);
    $accounts['mine-transfer']=(int)$pdo->lastInsertId();

    $makeBooking=static function(string $key,int $org,string $start) use ($pdo,$users,$day,&$slots,&$bookings):void{
        $end=(new DateTimeImmutable($start))->modify('+30 minutes')->format('H:i');
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$org,$day,$start,$end,100000]);
        $slots[$key]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$key],$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$key]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',100000,?)",
            [$bookings[$key],$users['manager']]);
    };
    $makeBooking('mine',$orgs['mine'],'09:00');
    $makeBooking('settled',$orgs['mine'],'10:00');
    $makeBooking('other',$orgs['other'],'09:00');

    $makeReceipt=static function(string $key,string $booking,string $method,int $amount,int $actor,?int $account=null)
        use ($pdo,&$receipts,$bookings):void{
        $ref=$method==='cash'?null:'manual-ref-'.$key;
        query('INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token) VALUES(?,?,?,?,?,UTC_TIMESTAMP(),?,?)',
            [$bookings[$booking],$method,$account,$amount,$ref,$actor,bin2hex(random_bytes(32))]);
        $receipts[$key]=(int)$pdo->lastInsertId();
    };
    $makeReceipt('cash','mine','cash',20000,$users['finance']);
    $makeReceipt('pos','mine','pos',50000,$users['finance'],$accounts['mine-pos']);
    $makeReceipt('transfer','mine','transfer',10000,$users['manager'],$accounts['mine-transfer']);
    $makeReceipt('foreign','other','pos',5000,$users['finance'],$accounts['other-pos']);
    $makeReceipt('settled-cash','settled','cash',100000,$users['finance']);
    $makeReceipt('settled-pending','settled','pos',10000,$users['finance'],$accounts['mine-pos']);

    $db=new \Queue\Infrastructure\Database($pdo);
    $ledger=new \Queue\Service\ManualCollectionLedger($db);
    $review=new \Queue\Service\ManualReceiptReviewService($db);
    $reception=new \Queue\Service\ReceptionService($db);
    $issuedService=new \Queue\Service\IssuedReceiptService($db);
    $initial=$ledger->totals($bookings['mine']);
    reviewAssert($initial['accepted_irr']===20000 && $initial['pending_irr']===60000,
        'cash counts but unreconciled POS and transfer do not count');
    $balance=$reception->balance($bookings['mine'],100000);
    reviewAssert($balance['received_irr']===20000 && $balance['pending_manual_irr']===60000,
        'settlement exposes pending distinctly from accepted collections');

    $login($users['finance']);
    $denied=false;
    try{$reception->execute($orgs['mine'],$bookings['mine'],'receipt',[
        'amount'=>'30000','method'=>'cash','request_token'=>bin2hex(random_bytes(32)),
        'paid_at'=>(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i')
    ]);}catch(RuntimeException $e){$denied=$e->getCode()===422;}
    reviewAssert($denied,'pending POS/transfer reserves available balance against double collection');
    $denied=false;
    try{$review->decide($orgs['mine'],$receipts['pos'],'accepted',
        ['reason'=>'No permission','evidence_reference'=>'ledger']);}
    catch(RuntimeException $e){$denied=$e->getCode()===403;}
    reviewAssert($denied,'finance operator cannot approve a receipt');

    $login($users['manager']);
    $missing=false;
    try{$review->decide($orgs['mine'],$receipts['pos'],'accepted',
        ['reason'=>'Reviewed without proof','evidence_reference'=>'']);}
    catch(RuntimeException $e){$missing=$e->getCode()===422;}
    reviewAssert($missing,'accepted manual review requires independent evidence reference');

    $review->decide($orgs['mine'],$receipts['pos'],'accepted',
        ['reason'=>'Compared against report','evidence_reference'=>'POS-SETTLEMENT-'.$suffix]);
    $now=$ledger->totals($bookings['mine']);
    reviewAssert($now['accepted_irr']===70000 && $now['pending_irr']===10000,
        'accepted POS is counted once while transfer remains pending');
    reviewAssert(count($review->pending($orgs['mine']))===2,
        'pending queue contains only unit-local manual receipts');
    $repeat=false;
    try{$review->decide($orgs['mine'],$receipts['pos'],'accepted',
        ['reason'=>'Repeat','evidence_reference'=>'again']);}
    catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    reviewAssert($repeat,'review is immutable and cannot be approved twice');

    $self=false;
    try{$review->decide($orgs['mine'],$receipts['transfer'],'accepted',
        ['reason'=>'Self-approved','evidence_reference'=>'internal']);}
    catch(RuntimeException $e){$self=$e->getCode()===403;}
    reviewAssert($self,'manager who entered transfer cannot self-approve');
    $foreign=false;
    try{$review->decide($orgs['mine'],$receipts['foreign'],'rejected',
        ['reason'=>'Cross tenant','evidence_reference'=>'']);}
    catch(RuntimeException $e){$foreign=$e->getCode()===404;}
    reviewAssert($foreign,'foreign unit receipt is protected');
    $review->decide($orgs['mine'],$receipts['transfer'],'rejected',
        ['reason'=>'Not present in bank report','evidence_reference'=>'']);
    $after=$ledger->totals($bookings['mine']);
    reviewAssert($after['accepted_irr']===70000 && $after['pending_irr']===0
        && $after['rejected_irr']===10000,'rejection releases reservation without adding accepted funds');
    reviewAssert((int)query('SELECT amount_irr FROM reception_receipts WHERE id=?',[$receipts['transfer']])->fetchColumn()===10000,
        'original transfer entry is unchanged after rejection');

    $blocked=false;
    try{$issuedService->issue($orgs['mine'],$bookings['settled'],'settlement',$users['manager']);}
    catch(RuntimeException $e){$blocked=$e->getCode()===409;}
    reviewAssert($blocked,'zero balance cannot be settled with unresolved manual POS');
    $review->decide($orgs['mine'],$receipts['settled-pending'],'rejected',
        ['reason'=>'Duplicate manual submission','evidence_reference'=>'']);
    $number=$issuedService->issue($orgs['mine'],$bookings['settled'],'settlement',$users['manager']);
    $issued[]=$number;
    $snapshot=$issuedService->readForManager($orgs['mine'],$number);
    reviewAssert((int)$snapshot['snapshot']['amounts']['received_irr']===100000
        && (int)$snapshot['snapshot']['pending_manual_irr']===0,
        'settlement snapshot contains accepted cash and zero pending review');
    // Do not change amounts already used for accepted/rejected reviews.
    $corrector=new \Queue\Service\ManualReceiptCorrectionService($db);
    foreach(['pos','transfer'] as $reviewedKey){
        $frozen=false;
        try{$corrector->correct($orgs['mine'],$receipts[$reviewedKey],[
            'amount'=>'1000','reason'=>'Attempt to edit reviewed evidence',
            'request_token'=>bin2hex(random_bytes(32))
        ]);}catch(RuntimeException $e){$frozen=$e->getCode()===409;}
        reviewAssert($frozen,'reviewed '.$reviewedKey.' cannot be corrected');
    }
    $makeReceipt('precorrected','mine','pos',5000,$users['finance'],$accounts['mine-pos']);
    $corrector->correct($orgs['mine'],$receipts['precorrected'],[
        'amount'=>'1000','reason'=>'Mistaken POS input','request_token'=>bin2hex(random_bytes(32))
    ]);
    $invalidAcceptance=false;
    try{$review->decide($orgs['mine'],$receipts['precorrected'],'accepted',[
        'reason'=>'Stale receipt amount','evidence_reference'=>'stale'
    ]);}catch(RuntimeException $e){$invalidAcceptance=$e->getCode()===409;}
    reviewAssert($invalidAcceptance,'corrected receipt cannot be approved at original amount');
    $review->decide($orgs['mine'],$receipts['precorrected'],'rejected',[
        'reason'=>'Original amount invalid','evidence_reference'=>''
    ]);
    reviewAssert((string)query('SELECT decision FROM reception_receipt_reviews WHERE receipt_id=?',
        [$receipts['precorrected']])->fetchColumn()==='rejected','corrected receipt may be rejected');
    echo "Manual review, role separation, immutable evidence and settlement tests passed\n";
}finally{
    $_SESSION=$previousSession;
    foreach($issued as $number)query('DELETE FROM issued_receipts WHERE receipt_number=?',[$number]);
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
    foreach($orgs as $id){
        query('DELETE FROM reception_operator_roles WHERE organization_id=?',[$id]);
        query('DELETE FROM organization_users WHERE organization_id=?',[$id]);
        query('DELETE FROM organizations WHERE id=?',[$id]);
    }
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
