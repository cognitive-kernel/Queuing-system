<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/src/core/init.php';

$id = filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$decision = (string)($argv[2]??'');
$evidence = (string)($argv[3]??'');
$reason = (string)($argv[4]??'');
$managerId = filter_var(getenv('SMS_RECONCILE_MANAGER_ID'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id || !$managerId || !in_array($decision,['accepted','not-accepted'],true)
    || trim($evidence)==='' || trim($reason)==='') {
    fwrite(STDERR,"Usage: SMS_RECONCILE_MANAGER_ID=MANAGER_USER_ID php bin/reconcile-booking-sms.php ID accepted|not-accepted EVIDENCE_REFERENCE \"REASON\"\n");
    exit(1);
}

$manager=query('SELECT id,password_hash,session_version FROM users WHERE id=? AND is_active=1',[$managerId])->fetch();
$target=query(
    'SELECT s.organization_id FROM booking_sms_outbox n
     JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id
     WHERE n.id=?',
    [$id]
)->fetch();
if(!$manager || !$target) {
    fwrite(STDERR,"Manager or notification not found\n");
    exit(1);
}
$_SESSION=[
    'user_id'=>(int)$manager['id'],
    'last_activity'=>time(),
    'session_version'=>(int)$manager['session_version'],
    'password_fingerprint'=>passwordFingerprint((string)$manager['password_hash']),
];

try {
    $result=(new \Queue\Service\BookingSmsReconciliationService(new \Queue\Infrastructure\Database(db())))
        ->reconcile((int)$target['organization_id'],(int)$id,$decision,$reason,$evidence);
    echo "Reconciled as ".$result['status']."; evidence recorded\n";
} catch (Throwable $error) {
    fwrite(STDERR,"Reconciliation failed; verify manager access, provider evidence and notification eligibility\n");
    exit(1);
}
