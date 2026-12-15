<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function topupAssert(bool $ok,string $label): void
{
    if(!$ok)throw new RuntimeException($label);
}

/** No real network call: exercise the exact checkout + bank-confirmation flow. */
final class TopUpFakeGateway implements \Queue\Payment\PaymentGateway
{
    private int $counter=0;
    public array $amounts=[];
    public function request(string $merchant,int $amount,string $callback): string
    {
        if($merchant!=='test-merchant'||!str_contains($callback,'token='))
            throw new RuntimeException('Unexpected gateway request');
        $this->amounts[]=$amount;
        return str_pad((string)++$this->counter,36,'A',STR_PAD_LEFT);
    }
    public function verify(string $merchant,int $amount,string $authority): string
    {
        if($merchant!=='test-merchant'||!in_array($amount,$this->amounts,true)
           ||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))
            throw new RuntimeException('Unexpected bank confirmation');
        return (string)(800000+$this->counter);
    }
    public function redirectUrl(string $authority): string
    {
        return 'https://fake-gateway.test/pay/'.$authority;
    }
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$org=0;
$customers=[];
$slots=[];
$bookings=[];
try{
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Top-up regression','topup-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    foreach(['A','B'] as $name){
        query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
            ['topup-'.$suffix.$name,'0916'.substr($suffix,0,6).($name==='A'?'1':'2'),
             'Topup',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $customers[$name]=(int)$pdo->lastInsertId();
    }
    $date=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    $newBooking=static function(int $fee,string $time) use($org,$customers,$date,$pdo,&$slots,&$bookings): array {
        $end=(new DateTimeImmutable($date.' '.$time,new DateTimeZone('Asia/Tehran')))
            ->modify('+30 minutes')->format('H:i');
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,2,1,?)',
            [$org,$date,$time,$end,$fee]);
        $slot=(int)$pdo->lastInsertId();$slots[]=$slot;
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slot,$customers['A'],$fee,strtoupper(bin2hex(random_bytes(8)))]);
        $booking=(int)$pdo->lastInsertId();$bookings[]=$booking;
        return [$booking,$slot];
    };
    [$booking,$slot]=$newBooking(100000,'09:00');
    // Original deposit was already confirmed and allocated this booking.
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,provider,
         merchant_snapshot,total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,?,'zarinpal',?,100000,40,40000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$org,$customers['A'],$slot,$booking,$org,'legacy-proof','bank-deposit-ref']);
    $db=new \Queue\Infrastructure\Database($pdo);
    $gateway=new TopUpFakeGateway();
    $service=new \Queue\Service\PaymentTopUpService(
        $db,new \Queue\Repository\PaymentIntentRepository($db),
        static fn(int $id,string $kind):array=>['provider'=>'zarinpal','owner'=>$org,'secret'=>'test-merchant']
    );
    $token=$service->create($booking,$customers['A']);
    $topup=query('SELECT * FROM booking_payment_intents WHERE public_token=?',[$token])->fetch();
    topupAssert($topup['purpose']==='topup' && (int)$topup['booking_id']===$booking
        && (int)$topup['payable_irr']===60000 && (int)$topup['total_irr']===100000
        && (int)$topup['capacity_reserved']===0,
        'top-up is for exact outstanding amount and existing booking');
    topupAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'top-up creation does not allocate capacity');
    $blocked=false;
    try{$service->create($booking,$customers['A']);}catch(RuntimeException $e){$blocked=$e->getCode()===409;}
    topupAssert($blocked,'concurrent payment attempts are rejected');
    $blocked=false;
    try{$service->create($booking,$customers['B']);}catch(RuntimeException $e){$blocked=$e->getCode()===404;}
    topupAssert($blocked,'other customer cannot pay booking without authorization');
    $checkout=new \Queue\Service\PaymentCheckoutService($db,$gateway);
    $url=$checkout->start($token,$customers['A'],'https://test.example/?route=payment-return');
    topupAssert(str_starts_with($url,'https://fake-gateway.test/pay/'),'top-up checkout requests bank payment');
    $authority=(string)query('SELECT authority FROM booking_payment_intents WHERE public_token=?',[$token])->fetchColumn();
    $confirmation=new \Queue\Service\PaymentConfirmationService(
        $db,new \Queue\Repository\BookingRepository($db),$gateway
    );
    topupAssert($confirmation->confirm($token,$authority)===$booking,
        'confirmed top-up reuses the original booking');
    topupAssert($confirmation->confirm($token,$authority)===$booking,
        'repeat bank callback is idempotent');
    $state=query('SELECT status,provider_reference,paid_at,capacity_reserved FROM booking_payment_intents WHERE public_token=?',[$token])->fetch();
    topupAssert($state['status']==='paid' && (int)$state['capacity_reserved']===0 && $state['paid_at']!==null && $state['provider_reference']!==null,
        'server verified bank proof stored');
    topupAssert((int)query('SELECT COUNT(*) FROM bookings WHERE id=?',[$booking])->fetchColumn()===1
        && (int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'bank confirmation never creates another booking or changes capacity');
    $balance=(new \Queue\Service\ReceptionService($db))->balance($booking,100000);
    topupAssert($balance['balance_irr']===0 && $balance['received_irr']===100000,
        'top-up settles the entire outstanding balance');
    $blocked=false;
    try{$service->create($booking,$customers['A']);}catch(RuntimeException $e){$blocked=$e->getCode()===409;}
    topupAssert($blocked,'fully settled booking cannot be charged again');

    // If booking is cancelled during external payment, persist the verified
    // charge as a manual-review liability without creating/releasing slots.
    [$cancelBooking,$cancelSlot]=$newBooking(50000,'10:00');
    $cancelToken=$service->create($cancelBooking,$customers['A']);
    $checkout->start($cancelToken,$customers['A'],'https://test.example/?route=payment-return');
    $cancelAuthority=(string)query('SELECT authority FROM booking_payment_intents WHERE public_token=?',
        [$cancelToken])->fetchColumn();
    query("UPDATE bookings SET status='cancelled' WHERE id=?",[$cancelBooking]);
    $requiresReview=false;
    try{$confirmation->confirm($cancelToken,$cancelAuthority);}
    catch(DomainException $e){$requiresReview=true;}
    topupAssert($requiresReview,'paid callback after cancellation requires reconciliation');
    $pending=query('SELECT status,paid_at,provider_reference FROM booking_payment_intents WHERE public_token=?',
        [$cancelToken])->fetch();
    topupAssert($pending['status']==='review' && $pending['paid_at']!==null
        && $pending['provider_reference']!==null,'verified charge retained for operator review');
    topupAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$cancelSlot])->fetchColumn()===1,
        'reviewed top-up never decrements unrelated slot allocation');

    // Expiring an unstarted top-up must not decrement a confirmed booking.
    [$expBooking,$expSlot]=$newBooking(20000,'11:00');
    $expiredToken=$service->create($expBooking,$customers['A']);
    query('UPDATE booking_payment_intents SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE) WHERE public_token=?',
        [$expiredToken]);
    $output=[];
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/expire-payment-holds.php').' 2>&1',
        $output,$exit);
    topupAssert($exit===0,'expiry worker completed');
    topupAssert(query('SELECT status FROM booking_payment_intents WHERE public_token=?',
        [$expiredToken])->fetchColumn()==='expired','held top-up expires normally');
    topupAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$expSlot])->fetchColumn()===1,
        'expired top-up cannot release confirmed booking capacity');
    echo "Payment top-up integration checks passed\n";
}finally{
    if($org){
        query('DELETE r FROM booking_payment_refunds r JOIN booking_payment_intents p ON p.id=r.payment_id WHERE p.organization_id=?',[$org]);
        query('DELETE e FROM booking_payment_verification_evidence e JOIN booking_payment_intents p ON p.id=e.payment_id WHERE p.organization_id=?',[$org]);
        query('DELETE FROM booking_payment_intents WHERE organization_id=?',[$org]);
        foreach($bookings as $id)query('DELETE FROM bookings WHERE id=?',[$id]);
        foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
        foreach($customers as $id)query('DELETE FROM users WHERE id=?',[$id]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
}
