<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core.php';
$db=new \Queue\Infrastructure\Database(db());
$service=new \Queue\Service\PaymentConfirmationService($db,new \Queue\Repository\BookingRepository($db),new \Queue\Payment\ZarinpalGateway());
// Provider requests have a 20 second timeout. Stale claims need reconciliation.
query("UPDATE booking_payment_intents SET status='review' WHERE status IN ('requesting','verifying') AND state_changed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");
$rows=query("SELECT public_token,authority FROM booking_payment_intents WHERE status='review' AND paid_at IS NULL AND authority IS NOT NULL AND state_changed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE) ORDER BY state_changed_at LIMIT 25")->fetchAll();
foreach($rows as $row){
    try{$service->confirm($row['public_token'],$row['authority']);}
    catch(Throwable $e){fwrite(STDERR,"Payment remains under review\n");}
}
