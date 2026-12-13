<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';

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
    echo "Payment refund capacity and ledger checks passed\n";
} finally {
    if($payment)query('DELETE FROM booking_payment_refunds WHERE payment_id=?',[$payment]);
    if($payment)query('DELETE FROM booking_payment_intents WHERE id=?',[$payment]);
    if($organization)query("DELETE FROM audit_logs WHERE organization_id=? AND action='payment.refund.recorded'",[$organization]);
    if($slot)query('DELETE FROM slots WHERE id=?',[$slot]);
    if($customer)query('DELETE FROM users WHERE id=?',[$customer]);
    if($organization)query('DELETE FROM organizations WHERE id=?',[$organization]);
}
