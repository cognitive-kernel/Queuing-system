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
$paymentIds=[];
$providers=[];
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
    query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',
        [$orgs['mine'],'Legacy provider '.$suffix,'Specialist','Room 12']);
    $providers['mine']=(int)$pdo->lastInsertId();
    query('UPDATE bookings SET provider_id=? WHERE id=?',[$providers['mine'],$bookings['mine']]);
    receiptAssert((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$bookings['mine']])->fetchColumn()===0,
        'legacy receipt fixture has a provider snapshot without assignment history');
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
    receiptAssert($first['snapshot']['provider']==='Legacy provider '.$suffix
        && $first['snapshot']['provider_title']==='Specialist'
        && $first['snapshot']['location']==='Room 12',
        'legacy provider snapshot is included when assignment history is absent');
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

    $blocked=false;
    try{$service->issue($orgs['mine'],$bookings['other'],'refund',$users['manager']);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===404;}
    receiptAssert($blocked,'refund receipt cannot cross the organization boundary');
    $blocked=false;
    try{$service->issue($orgs['mine'],$bookings['mine'],'refund',$users['manager']);}
    catch(RuntimeException $exception){$blocked=$exception->getCode()===409;}
    receiptAssert($blocked,'refund receipt requires a confirmed external refund entry');

    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal',?,50000,100,50000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$orgs['mine'],$users['customer'],$slots['mine'],$bookings['mine'],$orgs['mine'],'receipt-refund-fixture','receipt-payment-ref-'.$suffix]);
    $paymentId=(int)$pdo->lastInsertId();
    $paymentIds[]=$paymentId;
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$paymentId,10000,'refund-partial-'.$suffix,'استرداد جزئی تأییدشده']);
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$paymentId,5000,'refund-final-'.$suffix,'تکمیل استرداد تأییدشده']);
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal',?,10000,100,10000,'review',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$orgs['mine'],$users['customer'],$slots['mine'],$bookings['mine'],$orgs['mine'],'receipt-review-refund-fixture','receipt-review-ref-'.$suffix]);
    $reviewPaymentId=(int)$pdo->lastInsertId();
    $paymentIds[]=$reviewPaymentId;
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$reviewPaymentId,4000,'refund-review-'.$suffix,'استرداد بیرونی پرداخت در انتظار تطبیق']);
    $receptionBalance=(new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database($pdo)))->balance($bookings['mine'],60000);
    receiptAssert($receptionBalance['refunded_irr']===15000 && $receptionBalance['refund_recorded_irr']===19000,
        'review payment refund is available for receipt without being counted as settled revenue');
    $refundNumber=$service->issue($orgs['mine'],$bookings['mine'],'refund',$users['manager']);
    $numbers[]=$refundNumber;
    $refundReceipt=$service->readForManager($orgs['mine'],$refundNumber);
    receiptAssert($refundReceipt['receipt_type']==='refund'
        && (int)$refundReceipt['snapshot']['refund_total_irr']===19000
        && (int)$refundReceipt['snapshot']['refund_count']===3
        && count($refundReceipt['snapshot']['refunds'])===3
        && $refundReceipt['snapshot']['refunds'][0]['external_reference']==='refund-partial-'.$suffix,
        'refund receipt preserves every confirmed external refund and its evidence in an immutable snapshot');
    $refundPublic=$service->verifyPublic($refundNumber,$service->verificationSignature($refundNumber));
    receiptAssert($refundPublic['amounts']['refund_total_irr']===19000
        && $refundPublic['amounts']['refund_count']===3,
        'public refund verification exposes only aggregate refund facts');
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$paymentId,1000,'refund-later-'.$suffix,'بعد از صدور رسید']);
    $oldRefund=$service->readForManager($orgs['mine'],$refundNumber);
    receiptAssert((int)$oldRefund['snapshot']['refund_total_irr']===19000
        && count($oldRefund['snapshot']['refunds'])===3,
        'refund receipt remains unchanged after a later refund ledger entry');
    receiptAssert(count($service->listForManager($orgs['mine'],$bookings['mine']))===2,
        'booking and refund receipts appear together in unit history');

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
    foreach($paymentIds as $paymentId){
        query('DELETE FROM booking_payment_refunds WHERE payment_id=?',[$paymentId]);
        query('DELETE FROM booking_payment_intents WHERE id=?',[$paymentId]);
    }
    foreach($bookings as $id)query('DELETE FROM bookings WHERE id=?',[$id]);
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($providers as $id)query('DELETE FROM service_providers WHERE id=?',[$id]);
    foreach($orgs as $id)query('DELETE FROM audit_logs WHERE organization_id=?',[$id]);
    if(isset($users['manager']))query('DELETE FROM organization_users WHERE user_id=?',[$users['manager']]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
