<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function customerRefundDetailsAssert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$pdo = db();
$db = new \\Queue\\Infrastructure\\Database($pdo);
$suffix = bin2hex(random_bytes(6));
$org = $customer = $slot = $booking = $payment = $obligation = 0;

try {
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',
        ['Refund bank '.$suffix, 'refund-bank-'.$suffix]);
    $org = (int)$pdo->lastInsertId();
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
        ['refund-bank-'.$suffix, 'Refund', 'Customer', password_hash($suffix, PASSWORD_DEFAULT)]);
    $customer = (int)$pdo->lastInsertId();

    $date = (new DateTimeImmutable('+7 days', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
        [$org, $date, '10:00', '10:30', 100000]);
    $slot = (int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
        [$slot, $customer, 100000, strtoupper(bin2hex(random_bytes(8)))]);
    $booking = (int)$pdo->lastInsertId();
    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,booking_id,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal','fixture',100000,100,100000,'paid',?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)), $org, $customer, $slot, $org, $booking, 'refund-bank-paid-'.$suffix]);
    $payment = (int)$pdo->lastInsertId();
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status)
        VALUES(?,?,?,25000,'booking_cancellation','awaiting_bank_details')",
        [$payment, $booking, $org]);
    $obligation = (int)$pdo->lastInsertId();

    $bban = '0540102680020817909002';
    $candidate = 'IR00'.$bban;
    $rearranged = substr($candidate, 4).substr($candidate, 0, 4);
    $digits = '';
    foreach (str_split($rearranged) as $char) $digits .= ctype_alpha($char) ? (string)(ord($char)-55) : $char;
    $remainder = 0;
    foreach (str_split($digits) as $digit) $remainder = ($remainder*10+(int)$digit)%97;
    $iban = 'IR'.str_pad((string)(98-$remainder), 2, '0', STR_PAD_LEFT).$bban;

    $service = new \\Queue\\Service\\CustomerRefundDetailsService($db);
    customerRefundDetailsAssert(count($service->pendingOrganizations($customer)) === 1,
        'customer sees only organizations with refund details outstanding');
    $saved = $service->saveForPendingRefunds($customer, strtolower($iban));
    customerRefundDetailsAssert($saved === 1, 'one bank detail entry covers the pending organization');
    customerRefundDetailsAssert(query('SELECT status FROM booking_refund_obligations WHERE id=?', [$obligation])->fetchColumn() === 'ready_for_payment',
        'bank details move pending obligation to ready for payment');

    $stored = query('SELECT encrypted_iban,iban_last4 FROM customer_refund_bank_accounts WHERE customer_id=? AND organization_id=?',
        [$customer, $org])->fetch();
    $plain = \\Queue\\Security\\IntegrationSecret::decrypt($stored['encrypted_iban'], $org, 'customer-refund-iban:'.$customer);
    customerRefundDetailsAssert($plain === $iban && $stored['iban_last4'] === substr($iban, -4),
        'bank details are encrypted at rest and decrypt only in organization context');

    $invalidRejected = false;
    try {
        $service->saveForPendingRefunds($customer, 'IR000000000000000000000000');
    } catch (RuntimeException $error) {
        $invalidRejected = $error->getCode() === 422;
    }
    customerRefundDetailsAssert($invalidRejected, 'invalid sheba checksum is rejected');
    echo "Customer refund bank details checks passed\n";
} finally {
    if ($obligation) query('DELETE FROM booking_refund_obligations WHERE id=?', [$obligation]);
    if ($payment) query('DELETE FROM booking_payment_intents WHERE id=?', [$payment]);
    if ($booking) query('DELETE FROM bookings WHERE id=?', [$booking]);
    if ($slot) query('DELETE FROM slots WHERE id=?', [$slot]);
    if ($customer) query('DELETE FROM users WHERE id=?', [$customer]);
    if ($org) query('DELETE FROM organizations WHERE id=?', [$org]);
}
