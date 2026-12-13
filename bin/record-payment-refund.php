<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$amount=filter_var($argv[2]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$reference=$argv[3]??'';
$reason=$argv[4]??'';
if(!$id||!$amount||!preg_match('/^[A-Za-z0-9_-]{1,128}$/D',$reference)||!preg_match('/^.{1,500}$/usD',$reason)||($argv[5]??'')!=='confirmed-external-refund'){
    fwrite(STDERR,"Usage: php bin/record-payment-refund.php PAYMENT_ID AMOUNT_IRR EXTERNAL_REFERENCE REASON confirmed-external-refund\nRecords an independently confirmed external refund; does not transfer funds.\n");exit(1);
}
$owner=query('SELECT organization_id FROM booking_payment_intents WHERE id=?',[$id])->fetchColumn();
if(!$owner)exit(1);
db()->beginTransaction();
try{
    query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$owner]);
    $payment=query("SELECT payable_irr,organization_id,slot_id,booking_id,status FROM booking_payment_intents WHERE id=? AND (status='paid' OR (status='review' AND paid_at IS NOT NULL AND provider_reference IS NOT NULL)) FOR UPDATE",[$id])->fetch();
    if(!$payment)throw new RuntimeException('Payment not found');
    $refunded=(int)query('SELECT COALESCE(SUM(amount_irr),0) FROM booking_payment_refunds WHERE payment_id=?',[$id])->fetchColumn();
    if($amount>(int)$payment['payable_irr']-$refunded)throw new RuntimeException('Refund exceeds payment');
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',[$id,$amount,$reference,$reason]);
    query('INSERT INTO audit_logs(actor_id,action,organization_id,payload_json) VALUES(NULL,?,?,?)',['payment.refund.recorded',$payment['organization_id'],json_encode(['payment_id'=>$id,'amount_irr'=>$amount],JSON_THROW_ON_ERROR)]);
    if($payment['status']==='review' && $payment['booking_id']===null && $refunded+$amount===(int)$payment['payable_irr']){
        // A verified payment in review already released its reservation hold
        // in PaymentConfirmationService::recordVerifiedReview(). Refunding it
        // is financial bookkeeping only: decrementing slot.booked_count here
        // could steal another customer's confirmed booking or pending hold.
        query("UPDATE booking_payment_intents SET status='refunded' WHERE id=?",[$id]);
    }
    db()->commit();
    echo "Confirmed external refund recorded.\n";
}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Refund recording failed\n");exit(1);}
