<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

/**
 * Integration regression: a verified, unbooked payment moved to "review"
 * has already surrendered its hold at verification time. An external
 * refund must never decrement another customer's slot occupancy.
 */
function refundAssert(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$suffix=bin2hex(random_bytes(6));
$pdo=db();
$organization=0;
$customer=0;
$slot=0;
$payment=0;
$paidBooking=0;
$paidPayment=0;
$orphanPayment=0;
$secondPayment=0;
try {
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Refund regression','refund-'.$suffix]);
    $organization=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
        ['refund-'.$suffix,'0915'.substr($suffix,0,7),'Refund','Fixture',password_hash($suffix,PASSWORD_DEFAULT)]);
    $customer=(int)$pdo->lastInsertId();
    $date=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    // Count 1 is another customer's existing allocation, not the reviewed
    // payment: that payment's hold was already released before refund.
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,2,1,?)',
        [$organization,$date,'09:00','09:30',50000]);
    $slot=(int)$pdo->lastInsertId();
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal',?,50000,100,50000,'review',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$organization,$customer,$slot,$organization,'test-only-no-key','test-verified-ref']);
    $payment=(int)$pdo->lastInsertId();

    $runRefund=static function(int $id,int $amount,string $reference): int {
        $command=escapeshellarg(PHP_BINARY).' '.
            escapeshellarg(dirname(__DIR__).'/bin/record-payment-refund.php').' '.
            escapeshellarg((string)$id).' '.
            escapeshellarg((string)$amount).' '.
            escapeshellarg($reference).' '.
            escapeshellarg('Integration regression refund').' '.
            escapeshellarg('confirmed-external-refund').' 2>&1';
        exec($command,$output,$exitCode);
        return (int)$exitCode;
    };
    refundAssert($runRefund($payment,20000,'partial-'.$suffix)===0,'partial refund recorded');
    refundAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'partial review refund preserves other allocation');
    refundAssert(query('SELECT status FROM booking_payment_intents WHERE id=?',[$payment])->fetchColumn()==='review',
        'partially refunded review remains pending');
    refundAssert($runRefund($payment,30000,'final-'.$suffix)===0,'full review refund recorded');
    refundAssert(query('SELECT status FROM booking_payment_intents WHERE id=?',[$payment])->fetchColumn()==='refunded',
        'review becomes refunded after complete external refund');
    refundAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'full review refund cannot decrement someone else\'s capacity');
    refundAssert((int)query('SELECT COALESCE(SUM(amount_irr),0) FROM booking_payment_refunds WHERE payment_id=?',[$payment])->fetchColumn()===50000,
        'exact external-refund total preserved');
    refundAssert($runRefund($payment,30000,'final-'.$suffix)!==0,'duplicate full refund rejected');
    refundAssert((int)query('SELECT COUNT(*) FROM booking_payment_refunds WHERE payment_id=?',[$payment])->fetchColumn()===2,
        'duplicate refund leaves immutable ledger unchanged');
    // Paid bookings retain their appointment and occupied slot when money
    // is refunded: financial status is independent from booking cancellation.
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
        [$slot,$customer,50000,strtoupper(bin2hex(random_bytes(8)))]);
    $paidBooking=(int)$pdo->lastInsertId();
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,booking_id,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal',?,50000,100,50000,'paid',?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$organization,$customer,$slot,$organization,
         'test-only-no-key',$paidBooking,'paid-verified-ref']);
    $paidPayment=(int)$pdo->lastInsertId();
    refundAssert($runRefund($paidPayment,20000,'paid-partial-'.$suffix)===0,
        'partial paid-booking refund recorded');
    refundAssert(query('SELECT status FROM booking_payment_intents WHERE id=?',[$paidPayment])->fetchColumn()==='paid',
        'partially refunded booked payment remains paid with separate refund ledger');
    refundAssert($runRefund($paidPayment,30000,'paid-final-'.$suffix)===0,
        'full paid-booking refund recorded');
    refundAssert(query('SELECT status FROM booking_payment_intents WHERE id=?',[$paidPayment])->fetchColumn()==='refunded',
        'full refund of a booked payment changes financial status');
    refundAssert(query('SELECT status FROM bookings WHERE id=?',[$paidBooking])->fetchColumn()==='confirmed',
        'external refund does not silently cancel the appointment');
    refundAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'full booked refund does not silently release capacity');
    refundAssert($runRefund($paidPayment,1,'paid-extra-'.$suffix)!==0,
        'additional refund rejected after full paid-booking refund');

    $runAudit=static function(int $id): array {
        $command=escapeshellarg(PHP_BINARY).' '.
            escapeshellarg(dirname(__DIR__).'/bin/audit-booking-finances.php').' '.
            escapeshellarg((string)$id).' 2>&1';
        $output=[];
        exec($command,$output,$exitCode);
        refundAssert($exitCode===0,'tenant finance audit command exits successfully');
        $result=json_decode(implode("\n",$output),true,512,JSON_THROW_ON_ERROR);
        refundAssert(is_array($result),'finance audit returns valid JSON');
        return $result;
    };
    $report=$runAudit($organization);
    refundAssert($report['organization_id']===$organization && $report['read_only']===true,
        'finance audit scopes the report to the requested organization');
    refundAssert($report['summary']['refunded_count']===2 &&
        $report['summary']['critical_count']===0 &&
        $report['amounts']['refunded_irr']===100000 &&
        $report['amounts']['net_verified_irr']===0,
        'finance audit reconciles full verified refunds');

    // Financial installments are allowed per booking; each payment keeps
    // its own immutable proof and refund ledger. Guard the schema contract.
    refundAssert((int)query(
        "SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema=DATABASE() AND table_name='booking_payment_intents'
           AND column_name='booking_id' AND non_unique=0"
    )->fetchColumn()===0,'booking payment foreign key no longer unique');
    refundAssert((int)query(
        "SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema=DATABASE() AND table_name='booking_payment_intents'
           AND column_name='booking_id' AND non_unique=1"
    )->fetchColumn()>=1,'booking payment lookup remains indexed');
    // A second verified bank installment on the same booking must be included
    // in the reception ledger without multiplying the refund from the first.
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,booking_id,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal',?,30000,100,30000,'paid',?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$organization,$customer,$slot,$organization,
         'test-only-no-key',$paidBooking,'second-installment-ref']);
    $secondPayment=(int)$pdo->lastInsertId();
    $reception=new Queue\Service\ReceptionService(new Queue\Infrastructure\Database($pdo));
    $balance=$reception->balance($paidBooking,50000);
    refundAssert($balance['received_irr']===30000 && $balance['balance_irr']===20000,
        'multiple verified installments and full refund are aggregated correctly');
    // Financial event ledger deliberately does not store a user actor_id;
    // the external refund proof is its unique provider reference.
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$secondPayment,10000,'second-partial-'.$suffix,'test second refund']);
    $balance=$reception->balance($paidBooking,50000);
    refundAssert($balance['received_irr']===20000 && $balance['balance_irr']===30000,
        'refund of second installment is counted exactly once');
    $report=$runAudit($organization);
    refundAssert($report['amounts']['net_verified_irr']===20000,
        'finance audit agrees with the reception net verified amount');

    // Flag verified charges without a booking for operator reconciliation.
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal',?,25000,100,25000,'paid',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$organization,$customer,$slot,$organization,
         'test-only-no-key','orphan-ref']);
    $orphanPayment=(int)$pdo->lastInsertId();
    $report=$runAudit($organization);
    $orphanFindings=array_values(array_filter(
        $report['findings'],
        static fn(array $finding):bool=>in_array('paid_without_booking',$finding['critical'],true)
    ));
    refundAssert($report['summary']['critical_count']===1 &&
        count($orphanFindings)===1 && $orphanFindings[0]['payment_id']===$orphanPayment,
        'finance audit highlights verified payment lacking booking even after partial refunds');
    echo "Payment refund capacity and ledger checks passed\n";
} finally {
    foreach([$payment,$paidPayment,$orphanPayment,$secondPayment] as $paymentToDelete) {
        if($paymentToDelete)query('DELETE FROM booking_payment_refunds WHERE payment_id=?',[$paymentToDelete]);
    }
    foreach([$payment,$paidPayment,$orphanPayment,$secondPayment] as $paymentToDelete) {
        if($paymentToDelete)query('DELETE FROM booking_payment_intents WHERE id=?',[$paymentToDelete]);
    }
    if($paidBooking)query('DELETE FROM bookings WHERE id=?',[$paidBooking]);
    if($organization)query("DELETE FROM audit_logs WHERE organization_id=? AND action='payment.refund.recorded'",[$organization]);
    if($slot)query('DELETE FROM slots WHERE id=?',[$slot]);
    if($customer)query('DELETE FROM users WHERE id=?',[$customer]);
    if($organization)query('DELETE FROM organizations WHERE id=?',[$organization]);
}
