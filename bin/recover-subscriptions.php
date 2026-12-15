<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$service=new \Queue\Service\SubscriptionService(new \Queue\Infrastructure\Database(db()),new \Queue\Payment\ZarinpalGateway());
query("UPDATE subscription_payments SET status='review' WHERE status='requesting' AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");
$rows=query("SELECT token,authority FROM subscription_payments WHERE status IN ('awaiting','review') AND authority IS NOT NULL AND paid_at IS NULL AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE) AND (last_attempt_at IS NULL OR last_attempt_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)) ORDER BY COALESCE(last_attempt_at,created_at),id LIMIT 25")->fetchAll();
foreach($rows as $row){
    try{$service->confirm($row['token'],$row['authority']);}
    catch(Throwable $e){fwrite(STDERR,"Subscription remains under review\n");}
}
