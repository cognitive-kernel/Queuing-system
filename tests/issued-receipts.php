<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function receiptAssert(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];
$users=[];
$slots=[];
$bookings=[];
$numbers=[];
try {
    foreach(['mine','other'] as $label){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Receipt '.$label,'receipt-'.$label.'-'.$suffix]);
        $orgs[$label]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','customer'] as $label){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['receipt-'.$label.'-'.$suffix,'Receipt',$label,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$label]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['mine']]);
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$users['manager']])->fetchColumn();
    $_SESSION=['user_id'=>$users['manager'],'last_activity'=>time(),'session_version'=>0,
        'password_fingerprint'=>passwordFingerprint($hash)];
    $day=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['mine','other'] as $label){
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$orgs[$label],$day,'09:00','09:30',50000]);
        $slots[$label]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$label],$users['customer'],50000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$label]=(int)$pdo->lastInsertId();
    }
    $auditBefore=(int)query("SELECT COUNT(*) FROM audit_logs WHERE organization_id=? AND action='receipt.issue'",[$orgs['mine']])->fetchColumn();
    $service=new \Queue\Service\IssuedReceiptService(new \Queue\Infrastructure\Database($pdo));
    $number=$service->issue($orgs['mine'],$bookings['mine'],'booking',$users['manager']);
    $auditAfter=(int)query("SELECT COUNT(*) FROM audit_logs WHERE organization_id=? AND action='receipt.issue'",[$orgs['mine']])->fetchColumn();
    receiptAssert($auditAfter===$auditBefore+1,'receipt issuance and audit event are recorded together');
    $numbers[]=$number;
    receiptAssert(strlen($number)===32,'unique hexadecimal receipt identifier');
    $first=$service->readForManager($orgs['mine'],$number);
    $signature=$service->verificationSignature($number);
    receiptAssert(preg_match('/^[a-f0-9]{64}$/D',$signature)===1,'public receipt signature is fixed-length hexadecimal');
    $public=$service->verifyPublic($number,$signature);
    receiptAssert($public['receipt_number']===$number
        && $public['company']==='Receipt mine'
        && !array_key_exists('customer',$public)
        && !array_key_exists('provider',$public)
        && !array_key_exists('booking_reference',$public),
        'public verification exposes receipt facts without customer, provider or booking identifiers');
    $invalidSignature=false;
    try{$service->verifyPublic($number,str_repeat('0',64));}
    catch(RuntimeException $exception){$invalidSignature=$exception->getCode()===404;}
    receiptAssert($invalidSignature,'tampered public receipt signature is rejected');
    $unknownNumber=str_repeat('a',32);
    $unknown=false;
    try{$service->verifyPublic($unknownNumber,$service->verificationSignature($unknownNumber));}
    catch(RuntimeException $exception){$unknown=$exception->getCode()===404;}
    receiptAssert($unknown,'signed but nonexistent receipt is not reported as valid');
    receiptAssert($first['receipt_type']==='booking' &&
        (int)$first['snapshot']['amounts']['fee_irr']===50000 &&
        $first['snapshot']['unit']==='Receipt mine','receipt contains fixed authorized snapshot');
    query('UPDATE bookings SET fee_irr=60000 WHERE id=?',[$bookings['mine']]);
    $old=$service->readForManager($orgs['mine'],$number);
    receiptAssert((int)$old['snapshot']['amounts']['fee_irr']===50000,
        'issued financial snapshot does not change after booking update');
    receiptAssert(count($service->listForManager($orgs['mine'],$bookings['mine']))===1,
        'issued receipt appears in unit history');

    $blocked=false;
    try{$service->readForManager($orgs['other'],$number);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===404;}
    receiptAssert($blocked,'receipt number does not grant another tenant access');
    $blocked=false;
    try{$service->issue($orgs['mine'],$bookings['other'],'booking',$users['manager']);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===404;}
    receiptAssert($blocked,'cannot issue receipt for booking of another organization');
    $blocked=false;
    try{$service->issue($orgs['mine'],$bookings['mine'],'payment',$users['manager']);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===409;}
    receiptAssert($blocked,'payment receipt requires verified collected money');
    $blocked=false;
    try{$service->issue($orgs['mine'],$bookings['mine'],'settlement',$users['manager']);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===409;}
    receiptAssert($blocked,'settlement receipt requires zero balance');

    $failedNumber=null;
    $failingService=new \Queue\Service\IssuedReceiptService(
        new \Queue\Infrastructure\Database($pdo),
        static function(string $action,?int $orgId,array $payload) use (&$failedNumber): void {
            $failedNumber=(string)$payload['number'];
            \audit($action,$orgId,$payload);
            throw new RuntimeException('simulated audit persistence failure');
        }
    );
    $failed=false;
    try{$failingService->issue($orgs['mine'],$bookings['mine'],'booking',$users['manager']);}
    catch(RuntimeException $exception){$failed=$exception->getMessage()==='simulated audit persistence failure';}
    receiptAssert($failed && is_string($failedNumber) && $failedNumber!=='','audit failure is propagated');
    receiptAssert((int)query('SELECT COUNT(*) FROM issued_receipts WHERE receipt_number=?',[$failedNumber])->fetchColumn()===0,
        'receipt insert rolls back when audit persistence fails');
    receiptAssert((int)query("SELECT COUNT(*) FROM audit_logs WHERE organization_id=? AND action='receipt.issue' AND payload_json LIKE ?",[$orgs['mine'],'%'.$failedNumber.'%'])->fetchColumn()===0,
        'audit insert rolls back with receipt when issuance is incomplete');

    echo "Immutable receipt issuance, tenant boundary and financial state checks passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($numbers as $number)query('DELETE FROM issued_receipts WHERE receipt_number=?',[$number]);
    foreach($bookings as $id)query('DELETE FROM bookings WHERE id=?',[$id]);
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($orgs as $id)query('DELETE FROM audit_logs WHERE organization_id=?',[$id]);
    if(isset($users['manager']))query('DELETE FROM organization_users WHERE user_id=?',[$users['manager']]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
