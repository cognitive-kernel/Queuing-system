<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/src/core/init.php';
$id = filter_var($argv[1]??null,FILTER_VALIDATE_INT);
$decision = $argv[2]??'';
if (!$id || !in_array($decision,['accepted','not-accepted'],true)) {
    fwrite(STDERR,"Usage: php bin/reconcile-booking-sms.php ID accepted|not-accepted (verify provider records first)\n");
    exit(1);
}
db()->beginTransaction();
try {
    $status = $decision==='accepted'?'sent':'failed';
    $changed=query("UPDATE booking_sms_outbox SET status=?,claimed_at=NULL,sent_at=IF(?='sent',UTC_TIMESTAMP(),NULL) WHERE id=? AND status='sending' AND (claimed_at IS NULL OR claimed_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE))",[$status,$status,$id])->rowCount();
    if ($changed!==1) throw new RuntimeException('Not eligible for reconciliation');
    audit('booking.sms.reconciled',null,['notification'=>$id,'decision'=>$decision]);
    db()->commit();
    echo "Reconciled\n";
} catch (Throwable $e) {
    if(db()->inTransaction())db()->rollBack();
    fwrite(STDERR,"Reconciliation failed\n");
    exit(1);
}
