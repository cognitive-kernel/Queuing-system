<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function paymentReconcileAssert(bool $ok,string $label):void
{
    if(!$ok)throw new RuntimeException('M08 payment reconciliation: '.$label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$slots=[];$payments=[];$obligations=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Payment reconcile '.$name,'payment-reconcile-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
        ['payment-reconcile-'.$suffix,'0916'.substr($suffix,0,7),'Payment','Finance',password_hash($suffix,PASSWORD_DEFAULT)]);
    $users['finance']=(int)$pdo->lastInsertId();
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['finance'],$orgs['mine']]);

    $future=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    $createIntent=static function(
        string $name,string $purpose,int $capacity,string $status,string $expires,?string $claim=null
    )use($pdo,$orgs,$users,$future,&$slots,&$payments):array{
        $offset=count($slots)*30;
        $start=sprintf('%02d:%02d',10+intdiv($offset,60),$offset%60);
        $endOffset=$offset+30;
        $end=sprintf('%02d:%02d',10+intdiv($endOffset,60),$endOffset%60);
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,2,?,50000)',
            [$orgs['mine'],$future,$start,$end,$capacity]);
        $slot=(int)$pdo->lastInsertId();$slots[]=$slot;
        $token=bin2hex(random_bytes(32));
        query("INSERT INTO booking_payment_intents
            (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,
             merchant_snapshot,total_irr,deposit_percent,payable_irr,status,expires_at,
             capacity_reserved,verification_claim,purpose)
            VALUES(?,?,?,?,?,'zarinpal','finance-fixture',50000,100,50000,?,?,?, ?,?)",
            [$token,$orgs['mine'],$users['finance'],$slot,$orgs['mine'],$status,$expires,$capacity,$claim,$purpose]);
        $id=(int)$pdo->lastInsertId();$payments[]=$id;
        return ['id'=>$id,'slot'=>$slot];
    };

    $expired=gmdate('Y-m-d H:i:s',time()-600);
    $futureExpiry=gmdate('Y-m-d H:i:s',time()+3600);
    $booking=$createIntent('booking','booking',1,'awaiting',$expired);
    $topup=$createIntent('topup','topup',0,'review',$expired);
    $fresh=$createIntent('fresh','booking',1,'awaiting',$futureExpiry);
    $activeClaim=$createIntent('claim','booking',1,'awaiting',$expired,str_repeat('c',32));
    $withEvidence=$createIntent('evidence','booking',1,'review',$expired);
    query("INSERT INTO booking_payment_verification_evidence(payment_id,verification_claim,provider_reference) VALUES(?,?,?)",
        [$withEvidence['id'],str_repeat('d',32),'BANK-VERIFIED-123']);

    $login=static function(int $id):void{
        $account=query('SELECT password_hash,session_version FROM users WHERE id=?',[$id])->fetch();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>(int)$account['session_version'],
            'password_fingerprint'=>passwordFingerprint((string)$account['password_hash'])];
    };
    $login($users['finance']);
    $db=new \Queue\Infrastructure\Database($pdo);
    $service=new \Queue\Service\PaymentReconciliationService($db);
    $queue=$service->queue($orgs['mine']);
    paymentReconcileAssert(count($queue)===2,'only expired, unclaimed attempts without bank evidence appear in the finance queue');
    $queueIds=array_map('intval',array_column($queue,'id'));
    paymentReconcileAssert($queueIds===[$booking['id'],$topup['id']]
        || $queueIds===[$topup['id'],$booking['id']],
        'queue is scoped to the current organization and excludes active claims and verified evidence');

    $closed=$service->closeUnpaid($orgs['mine'],$booking['id'],
        'Provider confirms this payment was closed unpaid','BANK-CASE-1001');
    paymentReconcileAssert($closed['status']==='failed' && $closed['capacity_released'],
        'booking payment is closed only with evidence and its owned capacity is released');
    paymentReconcileAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$booking['slot']])->fetchColumn()===0,
        'only the reserved booking capacity is decremented');
    $bookingRow=query('SELECT status,capacity_reserved FROM booking_payment_intents WHERE id=?',[$booking['id']])->fetch();
    paymentReconcileAssert($bookingRow['status']==='failed' && (int)$bookingRow['capacity_reserved']===0,
        'closed payment no longer owns booking capacity');
    paymentReconcileAssert((int)query('SELECT COUNT(*) FROM booking_payment_reconciliation_events WHERE payment_id=? AND evidence_reference=?',
        [$booking['id'],'BANK-CASE-1001'])->fetchColumn()===1,
        'provider evidence and manager decision are stored in append-only ledger');

    $closedTopup=$service->closeUnpaid($orgs['mine'],$topup['id'],
        'Provider confirms topup attempt closed unpaid','BANK-CASE-1002');
    paymentReconcileAssert($closedTopup['status']==='failed' && !$closedTopup['capacity_released'],
        'topup closure never releases booking capacity');
    paymentReconcileAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$topup['slot']])->fetchColumn()===0,
        'topup reconciliation leaves slot capacity unchanged');

    $duplicate=false;
    try{$service->closeUnpaid($orgs['mine'],$booking['id'],'Repeated decision','BANK-CASE-1003');}
    catch(RuntimeException $e){$duplicate=$e->getCode()===409;}
    paymentReconcileAssert($duplicate,'a closed payment cannot be reconciled twice');
    query("UPDATE booking_payment_intents SET status='awaiting',expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR),capacity_reserved=0 WHERE id=?",[$booking['id']]);
    $reopenedRejected=false;
    try{$service->closeUnpaid($orgs['mine'],$booking['id'],'Reopened payment cannot be closed again','BANK-CASE-1008');}
    catch(RuntimeException $e){$reopenedRejected=$e->getCode()===409;}
    paymentReconcileAssert($reopenedRejected,'append-only ledger prevents a second closure even if payment status is reopened');

    $freshRejected=false;
    try{$service->closeUnpaid($orgs['mine'],$fresh['id'],'Provider confirms closed unpaid','BANK-CASE-1004');}
    catch(RuntimeException $e){$freshRejected=$e->getCode()===409;}
    paymentReconcileAssert($freshRejected,'a payment whose expiry has not passed cannot be closed');

    $claimRejected=false;
    try{$service->closeUnpaid($orgs['mine'],$activeClaim['id'],'Provider confirms closed unpaid','BANK-CASE-1005');}
    catch(RuntimeException $e){$claimRejected=$e->getCode()===409;}
    paymentReconcileAssert($claimRejected,'an active verification claim cannot be closed');

    $evidenceRejected=false;
    try{$service->closeUnpaid($orgs['mine'],$withEvidence['id'],'Provider confirms closed unpaid','BANK-CASE-1006');}
    catch(RuntimeException $e){$evidenceRejected=$e->getCode()===409;}
    paymentReconcileAssert($evidenceRejected,'a payment with verified bank evidence cannot be marked unpaid');

    $verifiedQueue=$service->verifiedPaymentsQueue($orgs['mine']);
    paymentReconcileAssert(count($verifiedQueue)===1
        && (int)$verifiedQueue[0]['id']===$withEvidence['id']
        && $verifiedQueue[0]['provider_reference']==='BANK-VERIFIED-123',
        'verified bank evidence with a superseded/unsettled payment is exposed to finance for manual resolution');
    $refundDecision=$service->requireRefundForVerifiedPayment(
        $orgs['mine'],$withEvidence['id'],
        'Booking could not be completed after verified bank receipt',
        'BANK-CASE-VERIFIED-2001'
    );
    $obligations[]=$refundDecision['obligation_id'];
    paymentReconcileAssert($refundDecision['amount_irr']===50000 && $refundDecision['capacity_released'],
        'verified orphan payment becomes a full-value refund obligation and releases only its owned capacity');
    paymentReconcileAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$withEvidence['slot']])->fetchColumn()===0,
        'verified payment refund decision releases its outstanding booking hold exactly once');
    $verifiedRow=query('SELECT status,provider_reference,paid_at,capacity_reserved FROM booking_payment_intents WHERE id=?',[$withEvidence['id']])->fetch();
    paymentReconcileAssert($verifiedRow['status']==='review'
        && $verifiedRow['provider_reference']==='BANK-VERIFIED-123'
        && $verifiedRow['paid_at']!==null && (int)$verifiedRow['capacity_reserved']===0,
        'bank proof is promoted to the payment record without falsely marking the refund paid');
    $obligationRow=query('SELECT booking_id,amount_irr,reason,status FROM booking_refund_obligations WHERE id=?',[$refundDecision['obligation_id']])->fetch();
    paymentReconcileAssert($obligationRow['booking_id']===null
        && (int)$obligationRow['amount_irr']===50000
        && $obligationRow['reason']==='verified_payment_reconciliation'
        && $obligationRow['status']==='awaiting_bank_details',
        'verified payment without a booking is represented by a customer refund obligation');
    $refundQueue=(new \Queue\Service\RefundObligationSettlementService($db))->queue($orgs['mine']);
    paymentReconcileAssert(count($refundQueue)===1
        && (int)$refundQueue[0]['id']===$refundDecision['obligation_id']
        && $refundQueue[0]['reference_code']===null
        && (int)$refundQueue[0]['customer_id']===$users['finance'],
        'refund settlement queue includes verified orphan payments without requiring a booking row');
    $pendingRefundOrgs=(new \Queue\Service\CustomerRefundDetailsService($db))->pendingOrganizations($users['finance']);
    paymentReconcileAssert(count($pendingRefundOrgs)===1
        && (int)$pendingRefundOrgs[0]['organization_id']===$orgs['mine'],
        'customer refund details flow discovers obligations directly through the payment customer');

    $duplicateRefundRejected=false;
    try{$service->requireRefundForVerifiedPayment($orgs['mine'],$withEvidence['id'],'Duplicate refund decision','BANK-CASE-VERIFIED-2002');}
    catch(RuntimeException $e){$duplicateRefundRejected=$e->getCode()===409;}
    paymentReconcileAssert($duplicateRefundRejected
        && (int)query('SELECT COUNT(*) FROM booking_refund_obligations WHERE payment_id=?',[$withEvidence['id']])->fetchColumn()===1
        && (int)query('SELECT booked_count FROM slots WHERE id=?',[$withEvidence['slot']])->fetchColumn()===0,
        'a repeated verified-payment decision cannot duplicate the refund or release capacity twice');

    $foreignRefundRejected=false;
    try{$service->requireRefundForVerifiedPayment($orgs['other'],$withEvidence['id'],'Foreign refund decision','BANK-CASE-VERIFIED-2003');}
    catch(RuntimeException $e){$foreignRefundRejected=$e->getCode()===403;}
    paymentReconcileAssert($foreignRefundRejected,'finance operator cannot create a refund obligation for another organization');

    $tenantRejected=false;
    try{$service->closeUnpaid($orgs['other'],$fresh['id'],'Provider confirms closed unpaid','BANK-CASE-1007');}
    catch(RuntimeException $e){$tenantRejected=$e->getCode()===403;}
    paymentReconcileAssert($tenantRejected,'finance operator cannot reconcile another organization');

    paymentReconcileAssert((int)query("SELECT COUNT(*) FROM audit_logs WHERE organization_id=? AND action='booking.payment.reconciled.closed_unpaid'",
        [$orgs['mine']])->fetchColumn()===2,
        'both successful decisions are recorded in the organization audit log');
    echo "M08 manager payment reconciliation, evidence fencing and capacity ownership passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($obligations as $id) query('DELETE FROM booking_refund_obligations WHERE id=?',[$id]);
    foreach($payments as $id){
        query('DELETE FROM booking_payment_reconciliation_events WHERE payment_id=?',[$id]);
        query('DELETE FROM booking_payment_verification_evidence WHERE payment_id=?',[$id]);
        query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
    }
    foreach($slots as $slot)query('DELETE FROM slots WHERE id=?',[$slot]);
    foreach($orgs as $id)query('DELETE FROM organization_users WHERE organization_id=?',[$id]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
