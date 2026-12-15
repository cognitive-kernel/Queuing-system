<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id||($argv[2]??'')!=='provider-confirmed-closed-unpaid'){
    fwrite(STDERR,"Usage: php bin/reconcile-payment.php ID provider-confirmed-closed-unpaid\nUse only after independently verifying the provider has permanently closed the payment without collecting funds.\n");exit(1);
}
$row=query('SELECT organization_id FROM booking_payment_intents WHERE id=?',[$id])->fetch();
if(!$row)exit(1);
db()->beginTransaction();
try{
    query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$row['organization_id']]);
    $intent=query("SELECT slot_id,purpose,capacity_reserved FROM booking_payment_intents WHERE id=? AND status IN ('review','awaiting') AND paid_at IS NULL AND provider_reference IS NULL AND expires_at<=UTC_TIMESTAMP() AND NOT EXISTS (SELECT 1 FROM booking_payment_verification_evidence e WHERE e.payment_id=booking_payment_intents.id) FOR UPDATE",[$id])->fetch();
    if(!$intent)throw new RuntimeException('Payment not eligible');
    if($intent['purpose']==='booking' && (int)$intent['capacity_reserved']===1 && query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0',[$intent['slot_id']])->rowCount()!==1)throw new RuntimeException('Owned capacity inconsistency');
    query("UPDATE booking_payment_intents SET status='failed',capacity_reserved=0 WHERE id=?",[$id]);
    db()->commit();
    echo "Payment marked failed; initial booking hold released if applicable.\n";
}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Reconciliation failed\n");exit(1);}
