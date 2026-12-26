<?php
declare(strict_types=1);

if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';

$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$evidence=(string)($argv[2]??'');
$reason=(string)($argv[3]??'');
$managerId=filter_var(getenv('PAYMENT_RECONCILE_MANAGER_ID'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id||!$managerId||trim($evidence)===''||trim($reason)===''){
    fwrite(STDERR,"Usage: PAYMENT_RECONCILE_MANAGER_ID=MANAGER_USER_ID php bin/reconcile-payment.php ID EVIDENCE_REFERENCE \"REASON\"\n");
    exit(1);
}

$manager=query('SELECT id,password_hash,session_version FROM users WHERE id=? AND is_active=1',[$managerId])->fetch();
$target=query('SELECT organization_id FROM booking_payment_intents WHERE id=?',[$id])->fetch();
if(!$manager||!$target){
    fwrite(STDERR,"Manager or payment not found\n");
    exit(1);
}
$_SESSION=[
    'user_id'=>(int)$manager['id'],
    'last_activity'=>time(),
    'session_version'=>(int)$manager['session_version'],
    'password_fingerprint'=>passwordFingerprint((string)$manager['password_hash']),
];

try{
    $result=(new \Queue\Service\PaymentReconciliationService(new \Queue\Infrastructure\Database(db())))
        ->closeUnpaid((int)$target['organization_id'],(int)$id,$reason,$evidence);
    echo "Payment closed as unpaid; capacity released: ".($result['capacity_released']?'yes':'no')."; evidence recorded\n";
}catch(Throwable $error){
    fwrite(STDERR,"Reconciliation failed; verify finance access, provider evidence and payment eligibility\n");
    exit(1);
}
