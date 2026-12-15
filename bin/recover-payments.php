<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$db=new \Queue\Infrastructure\Database(db());
$service=new \Queue\Service\PaymentConfirmationService($db,new \Queue\Repository\BookingRepository($db),new \Queue\Payment\ZarinpalGateway());
// Provider requests have a 20 second timeout. Stale claims need reconciliation.
query("UPDATE booking_payment_intents SET status='review',verification_claim=NULL WHERE status IN ('requesting','verifying') AND state_changed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");
// Never re-verify a payment already witnessed as externally verified.
$rows=query("SELECT p.public_token,p.authority FROM booking_payment_intents p
             WHERE p.status='review' AND p.paid_at IS NULL AND p.authority IS NOT NULL
               AND p.state_changed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)
               AND NOT EXISTS (SELECT 1 FROM booking_payment_verification_evidence e WHERE e.payment_id=p.id)
             ORDER BY p.state_changed_at LIMIT 25")->fetchAll();
foreach($rows as $row){
    try{$service->confirm($row['public_token'],$row['authority']);}
    catch(Throwable $e){fwrite(STDERR,"Payment remains under review\n");}
}
