<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

/**
 * Simulate a bank response that returns after a recovery worker has
 * superseded the verification lease. No external gateway is contacted.
 */
final class FencingFakeGateway implements \Queue\Payment\PaymentGateway
{
    public bool $supersede=false;
    public int $calls=0;

    public function __construct(private readonly \Queue\Infrastructure\Database $db) {}

    public function request(string $merchant,int $amount,string $callback): string
    {
        throw new RuntimeException('Request was not expected in verification test');
    }

    public function redirectUrl(string $authority): string
    {
        return 'https://fake-bank.example/pay/'.$authority;
    }

    public function verify(string $merchant,int $amount,string $authority): string
    {
        if($merchant!=='test-fencing-merchant'||$amount!==50000) {
            throw new RuntimeException('Unexpected bank verification');
        }
        $this->calls++;
        if($this->supersede) {
            // The old request's DB claim changes while the external
            // verification is still running. Its verified response must be
            // preserved as evidence without modifying the replacement lease.
            $this->db->query(
                "UPDATE booking_payment_intents SET verification_claim=REPEAT('b',32)
                 WHERE authority=? AND status='verifying'",
                [$authority]
            );
        }
        return $this->supersede?'BANK-VERIFIED-STALE':'BANK-VERIFIED-OK';
    }
}

function fencingAssert(bool $ok,string $label): void
{
    if(!$ok)throw new RuntimeException($label);
}

$pdo=db();
$db=new \Queue\Infrastructure\Database($pdo);
$org=0;
$user=0;
$slots=[];
$intents=[];
$booking=0;
try {
    $suffix=bin2hex(random_bytes(6));
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Fencing test','fencing-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
        ['fence-'.$suffix,'0915'.substr($suffix,0,7),'Fence','Test',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$user,$org]);
    $future=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    $createIntent=static function(string $time,string $authority)use($pdo,$org,$user,$future,&$slots,&$intents): array {
        $end=(new DateTimeImmutable($future.' '.$time,new DateTimeZone('Asia/Tehran')))
            ->modify('+30 minutes')->format('H:i');
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$org,$future,$time,$end,50000]);
        $slot=(int)$pdo->lastInsertId();
        $slots[]=$slot;
        $token=bin2hex(random_bytes(32));
        $snapshot=\Queue\Security\IntegrationSecret::encrypt('test-fencing-merchant',$org,'payment-intent:'.$token);
        query("INSERT INTO booking_payment_intents
            (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,
             merchant_snapshot,total_irr,deposit_percent,payable_irr,status,authority,expires_at)
            VALUES(?,?,?,?,?,'zarinpal',?,50000,100,50000,'awaiting',?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
            [$token,$org,$user,$slot,$org,$snapshot,$authority]);
        $id=(int)$pdo->lastInsertId();
        $intents[]=$id;
        return [$token,$slot,$id];
    };

    $authority1=str_repeat('A',36);
    [$token1,$slot1,$id1]=$createIntent('09:00',$authority1);
    $gateway=new FencingFakeGateway($db);
    $service=new \Queue\Service\PaymentConfirmationService(
        $db,new \Queue\Repository\BookingRepository($db),$gateway
    );
    $booking=$service->confirm($token1,$authority1);
    fencingAssert($booking>0,'verified payment creates exactly one booking');
    fencingAssert($service->confirm($token1,$authority1)===$booking && $gateway->calls===1,
        'repeat callback is idempotent and does not reverify bank');
    $confirmed=query('SELECT status,verification_claim,provider_reference,capacity_reserved FROM booking_payment_intents WHERE id=?',[$id1])->fetch();
    fencingAssert($confirmed['status']==='paid' && (int)$confirmed['capacity_reserved']===0 && strlen($confirmed['verification_claim'])===32
        && $confirmed['provider_reference']==='BANK-VERIFIED-OK','settlement retains its lease and bank reference');
    fencingAssert((int)query('SELECT COUNT(*) FROM booking_payment_verification_evidence WHERE payment_id=? AND verification_claim=? AND provider_reference=?',
        [$id1,$confirmed['verification_claim'],'BANK-VERIFIED-OK'])->fetchColumn()===1,
        'successful bank verification has exactly one durable evidence row');
    fencingAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot1])->fetchColumn()===1,
        'successful settlement retains original capacity reservation');

    $authority2=str_repeat('B',36);
    [$token2,$slot2,$id2]=$createIntent('10:00',$authority2);
    $gateway->supersede=true;
    $stale=false;
    try {$service->confirm($token2,$authority2);}
    catch(DomainException $e){$stale=str_contains($e->getMessage(),'superseded');}
    fencingAssert($stale,'superseded callback cannot finalize a newer verification claim');
    $staleRow=query('SELECT status,verification_claim,paid_at,provider_reference,capacity_reserved FROM booking_payment_intents WHERE id=?',[$id2])->fetch();
    fencingAssert($staleRow['status']==='verifying' && (int)$staleRow['capacity_reserved']===1
        && $staleRow['verification_claim']===str_repeat('b',32)
        && $staleRow['paid_at']===null && $staleRow['provider_reference']===null,
        'old callback cannot demote or overwrite the replacement worker state');
    fencingAssert((int)query('SELECT COUNT(*) FROM booking_payment_verification_evidence WHERE payment_id=? AND provider_reference=?',
        [$id2,'BANK-VERIFIED-STALE'])->fetchColumn()===1,
        'superseded bank response must remain durable evidence for finance team');
    fencingAssert((int)query('SELECT COUNT(*) FROM bookings WHERE slot_id=?',[$slot2])->fetchColumn()===0
        && (int)query('SELECT booked_count FROM slots WHERE id=?',[$slot2])->fetchColumn()===1,
        'a superseded callback never creates a booking or releases another hold');

    // Timeout recovery invalidates the claim, then deliberately avoids
    // automatic re-verification of already observed bank money.
    query('UPDATE booking_payment_intents SET state_changed_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 11 MINUTE) WHERE id=?',[$id2]);
    $log=[];
    exec(escapeshellarg(PHP_BINARY).' '.
        escapeshellarg(dirname(__DIR__).'/bin/recover-payments.php').' 2>&1',$log,$exit);
    fencingAssert($exit===0,'recovery worker exits successfully');
    $recovered=query('SELECT status,verification_claim FROM booking_payment_intents WHERE id=?',[$id2])->fetch();
    fencingAssert($recovered['status']==='review' && $recovered['verification_claim']===null,
        'recovery invalidates a timed-out verification lease');
    $audit=[];
    exec(escapeshellarg(PHP_BINARY).' '.
        escapeshellarg(dirname(__DIR__).'/bin/audit-booking-finances.php').' '.
        escapeshellarg((string)$org).' 2>&1',$audit,$auditExit);
    fencingAssert($auditExit===0,'finance audit runs successfully');
    $report=json_decode(implode("\n",$audit),true,512,JSON_THROW_ON_ERROR);
    $flagged=array_values(array_filter($report['findings'],static fn(array $f):bool=>
        $f['payment_id']===$id2 && in_array('bank_verified_attempt_needs_reconciliation',$f['review'],true)));
    fencingAssert(count($flagged)===1,'finance audit exposes the stale verified bank evidence');

    // An operator may not certify "unpaid" while a verified bank response
    // is already documented, even if the original intent is in review.
    query('UPDATE booking_payment_intents SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE) WHERE id=?',[$id2]);
    $recon=[];
    $command='PAYMENT_RECONCILE_MANAGER_ID='.escapeshellarg((string)$user).' '.
        escapeshellarg(PHP_BINARY).' '.
        escapeshellarg(dirname(__DIR__).'/bin/reconcile-payment.php').' '.
        escapeshellarg((string)$id2).' '.escapeshellarg('BANK-VERIFIED-STALE').' '.
        escapeshellarg('Provider evidence confirms this payment was received');
    exec($command.' 2>&1',$recon,$reconExit);
    fencingAssert($reconExit!==0,'operator cannot write off documented bank money as unpaid');
    fencingAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot2])->fetchColumn()===1,
        'reconciliation refusal cannot release disputed capacity');
    echo "Payment verification fencing and evidence checks passed\n";
} finally {
    foreach($intents as $id){
        query('DELETE FROM booking_payment_verification_evidence WHERE payment_id=?',[$id]);
        query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
    }
    if($booking){
        query('DELETE FROM booking_sms_outbox WHERE booking_id=?',[$booking]);
        query('DELETE FROM booking_reminders WHERE booking_id=?',[$booking]);
        query('DELETE FROM bookings WHERE id=?',[$booking]);
    }
    foreach($slots as $slot)query('DELETE FROM slots WHERE id=?',[$slot]);
    if($org)query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        if($user)query('DELETE FROM users WHERE id=?',[$user]);
    if($org)query('DELETE FROM organizations WHERE id=?',[$org]);
}
