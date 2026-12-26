<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function refundObligationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = db();
$db = new \Queue\Infrastructure\Database($pdo);
$suffix = bin2hex(random_bytes(6));
$org = 0;
$customer = 0;
$manager = 0;
$slot = 0;
$booking = 0;
$payment = 0;
$secondPayment = 0;
$obligation = 0;
$secondObligation = 0;
$thirdObligation = 0;
$secondProofPath = '';
$proofPath = '';
$proofDirectory = '';
$previousSession = $_SESSION ?? [];

try {
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',
        ['Refund settlement '.$suffix, 'refund-settlement-'.$suffix]);
    $org = (int)$pdo->lastInsertId();

    foreach (['manager','customer'] as $role) {
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['refund-settlement-'.$role.'-'.$suffix, 'Refund', $role, password_hash($suffix, PASSWORD_DEFAULT)]);
        if ($role === 'manager') {
            $manager = (int)$pdo->lastInsertId();
        } else {
            $customer = (int)$pdo->lastInsertId();
        }
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$manager, $org]);
    $hash = (string)query('SELECT password_hash FROM users WHERE id=?', [$manager])->fetchColumn();
    $_SESSION = [
        'user_id' => $manager,
        'last_activity' => time(),
        'session_version' => 0,
        'password_fingerprint' => passwordFingerprint($hash),
    ];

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
        [bin2hex(random_bytes(32)), $org, $customer, $slot, $org, $booking, 'settlement-paid-'.$suffix]);
    $payment = (int)$pdo->lastInsertId();

    query("INSERT INTO booking_payment_intents
        (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,merchant_snapshot,
         total_irr,deposit_percent,payable_irr,status,booking_id,provider_reference,paid_at,expires_at)
        VALUES(?,?,?,?,?,'zarinpal','fixture',100000,100,100000,'paid',?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)), $org, $customer, $slot, $org, $booking, 'settlement-paid-second-'.$suffix]);
    $secondPayment = (int)$pdo->lastInsertId();

    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status)
        VALUES(?,?,?,40000,'booking_cancellation','ready_for_payment')",
        [$payment, $booking, $org]);
    $obligation = (int)$pdo->lastInsertId();
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status)
        VALUES(?,?,?,60000,'cross_unit_tariff_difference','ready_for_payment')",
        [$payment, $booking, $org]);
    $secondObligation = (int)$pdo->lastInsertId();
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status)
        VALUES(?,?,?,10000,'booking_cancellation','ready_for_payment')",
        [$secondPayment, $booking, $org]);
    $thirdObligation = (int)$pdo->lastInsertId();

    $service = new \Queue\Service\RefundObligationSettlementService($db);
    $queue = $service->queue($org);
    refundObligationAssert(count($queue) === 3 && (int)$queue[0]['id'] === $obligation && (int)$queue[1]['id'] === $secondObligation && (int)$queue[2]['id'] === $thirdObligation,
        'finance queue is tenant-scoped and returns pending obligation');

    $missingProofRejected = false;
    try {
        $service->recordPaid($org, $obligation, 'external-'.$suffix, '');
    } catch (RuntimeException $error) {
        $missingProofRejected = $error->getCode() === 422;
    }
    refundObligationAssert($missingProofRejected, 'missing refund evidence is rejected');

    $proofDirectory = dirname(__DIR__).'/var/private/refund-proofs/'.$org;
    if (!is_dir($proofDirectory) && !mkdir($proofDirectory, 0700, true) && !is_dir($proofDirectory)) {
        throw new RuntimeException('cannot create private proof fixture directory');
    }
    $proofBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF\n".$suffix;
    $proofHash = hash('sha256', $proofBytes);
    $proofPath = $proofDirectory.'/'.$proofHash.'.pdf';
    if (file_put_contents($proofPath, $proofBytes) === false) {
        throw new RuntimeException('cannot create private proof fixture');
    }
    $proofRelative = 'var/private/refund-proofs/'.$org.'/'.$proofHash.'.pdf';
    $service->recordPaid($org, $obligation, 'external-'.$suffix, $proofRelative);
    $row = query('SELECT status,external_reference,proof_reference,paid_at
                  FROM booking_refund_obligations WHERE id=?', [$obligation])->fetch();
    refundObligationAssert($row['status'] === 'paid'
        && $row['external_reference'] === 'external-'.$suffix
        && $row['proof_reference'] === $proofRelative
        && $row['paid_at'] !== null, 'obligation becomes paid only with external and proof references');
    refundObligationAssert((int)query(
        'SELECT COALESCE(SUM(amount_irr),0) FROM booking_payment_refunds WHERE payment_id=?', [$payment]
    )->fetchColumn() === 40000, 'immutable refund ledger records the actual amount once');
    refundObligationAssert(query('SELECT status FROM booking_payment_intents WHERE id=?', [$payment])->fetchColumn() === 'paid',
        'partial external refund does not falsely mark the payment fully refunded');

    $secondProofBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF\nsecond-".$suffix;
    $secondProofHash = hash('sha256', $secondProofBytes);
    $secondProofPath = $proofDirectory.'/'.$secondProofHash.'.pdf';
    if (file_put_contents($secondProofPath, $secondProofBytes) === false) {
        throw new RuntimeException('cannot create second private proof fixture');
    }
    $secondProofRelative = 'var/private/refund-proofs/'.$org.'/'.$secondProofHash.'.pdf';
    $service->recordPaid($org, $secondObligation, 'external-second-'.$suffix, $secondProofRelative);
    refundObligationAssert(query('SELECT status FROM booking_payment_intents WHERE id=?', [$payment])->fetchColumn() === 'refunded',
        'payment becomes refunded only after all separate obligations are settled');

    $duplicateRejected = false;
    try {
        $service->recordPaid($org, $obligation, 'external-duplicate-'.$suffix, $proofRelative);
    } catch (RuntimeException $error) {
        $duplicateRejected = $error->getCode() === 409;
    }
    refundObligationAssert($duplicateRejected, 'paid obligation cannot be settled twice');
    refundObligationAssert((int)query(
        'SELECT COUNT(*) FROM booking_payment_refunds WHERE payment_id=?', [$payment]
    )->fetchColumn() === 2, 'duplicate settlement leaves refund ledger unchanged');

    $crossPaymentDuplicateRejected = false;
    try {
        $service->recordPaid($org, $thirdObligation, 'external-'.$suffix, $proofRelative);
    } catch (RuntimeException $error) {
        $crossPaymentDuplicateRejected = $error->getCode() === 409;
    }
    refundObligationAssert($crossPaymentDuplicateRejected,
        'the same bank transfer reference cannot settle obligations belonging to different payments in one organization');
    refundObligationAssert(query('SELECT status FROM booking_refund_obligations WHERE id=?', [$thirdObligation])->fetchColumn() === 'ready_for_payment',
        'duplicate transfer reference leaves the other obligation pending');
    $service->recordPaid($org, $thirdObligation, 'external-third-'.$suffix, $proofRelative);
    refundObligationAssert((int)query(
        'SELECT COUNT(*) FROM booking_payment_refunds WHERE payment_id=?', [$secondPayment]
    )->fetchColumn() === 1, 'a distinct transfer reference can settle the separate payment');

    echo "Refund obligation settlement checks passed\n";
} finally {
    $_SESSION = $previousSession;
    if ($proofPath !== '' && is_file($proofPath)) unlink($proofPath);
    if ($secondProofPath !== '' && is_file($secondProofPath)) unlink($secondProofPath);
    if ($proofDirectory !== '' && is_dir($proofDirectory)) rmdir($proofDirectory);
    if ($proofDirectory !== '' && is_dir(dirname($proofDirectory))) rmdir(dirname($proofDirectory));
    if ($obligation) query('DELETE FROM booking_refund_obligations WHERE id=?', [$obligation]);
    if ($secondObligation) query('DELETE FROM booking_refund_obligations WHERE id=?', [$secondObligation]);
    if ($thirdObligation) query('DELETE FROM booking_refund_obligations WHERE id=?', [$thirdObligation]);
    if ($payment) query('DELETE FROM booking_payment_refunds WHERE payment_id=?', [$payment]);
    if ($secondPayment) query('DELETE FROM booking_payment_refunds WHERE payment_id=?', [$secondPayment]);
    if ($payment) query('DELETE FROM booking_payment_intents WHERE id=?', [$payment]);
    if ($secondPayment) query('DELETE FROM booking_payment_intents WHERE id=?', [$secondPayment]);
    if ($booking) query('DELETE FROM bookings WHERE id=?', [$booking]);
    if ($slot) query('DELETE FROM slots WHERE id=?', [$slot]);
    if ($manager) query('DELETE FROM organization_users WHERE user_id=?', [$manager]);
    if ($customer) query('DELETE FROM users WHERE id=?', [$customer]);
    if ($manager) query('DELETE FROM users WHERE id=?', [$manager]);
    if ($org) query('DELETE FROM organizations WHERE id=?', [$org]);
}
