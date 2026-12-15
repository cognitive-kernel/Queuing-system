<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$evidence=trim($argv[3]??'');
if(!$id||($argv[2]??'')!=='provider-confirmed-permanently-unpaid'||strlen($evidence)<5||strlen($evidence)>250){fwrite(STDERR,"Usage: close-unpaid-subscription.php ID provider-confirmed-permanently-unpaid EVIDENCE\n");exit(1);}
$pdo=db();$pdo->beginTransaction();
try{
    $org=query('SELECT organization_id FROM subscription_payments WHERE id=?',[$id])->fetchColumn();
    if(!$org)throw new RuntimeException('Unknown payment');
    query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
    $changed=query("UPDATE subscription_payments SET status='closed' WHERE id=? AND status IN ('awaiting','review') AND paid_at IS NULL AND provider_reference IS NULL AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE) AND (last_attempt_at IS NULL OR last_attempt_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE))",[$id])->rowCount();
    if($changed!==1)throw new RuntimeException('Payment cannot be closed');
    query('INSERT INTO audit_logs(actor_id,organization_id,action,payload_json) VALUES(NULL,?,?,?)',[$org,'subscription.closed_unpaid',json_encode(['payment_id'=>$id,'evidence'=>$evidence],JSON_THROW_ON_ERROR)]);
    $pdo->commit();echo "Closed unpaid subscription\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Closure failed\n");exit(1);}
