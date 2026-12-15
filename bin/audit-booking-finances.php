<?php
declare(strict_types=1);

// Read-only, tenant-scoped financial reconciliation for scheduled operations.
// Run: php bin/audit-booking-finances.php ORGANIZATION_ID
// Never interprets a manual refund as provider-confirmed without its ledger.
if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/src/core/init.php';

$org=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$org || count($argv)!==2) {
    fwrite(STDERR,"Usage: php bin/audit-booking-finances.php ORGANIZATION_ID\n");
    exit(1);
}
if (!query('SELECT id FROM organizations WHERE id=?',[$org])->fetchColumn()) {
    fwrite(STDERR,"Organization not found\n");
    exit(1);
}

$statement=query(
    "SELECT p.id,p.status,p.payable_irr,p.paid_at,p.provider_reference,p.booking_id,
            b.status AS booking_status,
            COALESCE((SELECT SUM(r.amount_irr) FROM booking_payment_refunds r WHERE r.payment_id=p.id),0) AS refunded_irr,
            EXISTS(SELECT 1 FROM booking_payment_verification_evidence e WHERE e.payment_id=p.id) AS evidence_exists
     FROM booking_payment_intents p
     LEFT JOIN bookings b ON b.id=p.booking_id
     WHERE p.organization_id=?
       AND (p.status IN ('paid','review','refunded')
            OR EXISTS (SELECT 1 FROM booking_payment_refunds r WHERE r.payment_id=p.id))
     ORDER BY p.id",[$org]
);

$counts=['payment_count'=>0,'verified_count'=>0,'paid_count'=>0,'review_count'=>0,
         'refunded_count'=>0,'finding_count'=>0,'critical_count'=>0];
$totals=['verified_irr'=>0,'refunded_irr'=>0,'net_verified_irr'=>0];
$findings=[];
$truncated=false;
while ($payment=$statement->fetch()) {
    $counts['payment_count']++;
    $status=(string)$payment['status'];
    $payable=(int)$payment['payable_irr'];
    $refunded=(int)$payment['refunded_irr'];
    $verified=$payment['paid_at']!==null && $payment['provider_reference']!==null;
    if($verified){
        $counts['verified_count']++;
        $totals['verified_irr']+=$payable;
    }
    $totals['refunded_irr']+=$refunded;
    if($status==='paid')$counts['paid_count']++;
    elseif($status==='review')$counts['review_count']++;
    elseif($status==='refunded')$counts['refunded_count']++;

    $flags=[];
    $critical=[];
    if($refunded>$payable)$critical[]='over_refunded';
    if($status==='refunded' && $refunded!==$payable)$critical[]='refunded_state_mismatch';
    if($status==='paid' && $refunded===$payable)$critical[]='fully_refunded_still_paid';
    if($status==='paid' && $payment['booking_id']===null)$critical[]='paid_without_booking';
    if(in_array($status,['paid','refunded'],true) && !$verified)$critical[]='missing_bank_proof';
    if($refunded>0 && !$verified)$critical[]='refund_without_verified_charge';
    if($status==='review' && $verified)$flags[]='verified_payment_needs_resolution';
    if(!$verified && (int)$payment['evidence_exists']===1)$flags[]='bank_verified_attempt_needs_reconciliation';
    if($payment['booking_status']==='cancelled' && $status==='paid' && $refunded<$payable)
        $flags[]='cancelled_booking_payment_needs_review';
    if($refunded>0 && $refunded<$payable)$flags[]='partial_refund';

    if($critical || $flags) {
        $counts['finding_count']++;
        if($critical)$counts['critical_count']++;
        if(count($findings)<1000){
            $findings[]=[
                'payment_id'=>(int)$payment['id'],
                'booking_id'=>$payment['booking_id']===null?null:(int)$payment['booking_id'],
                'status'=>$status,'payable_irr'=>$payable,'refunded_irr'=>$refunded,
                'critical'=>$critical,'review'=>$flags
            ];
        }else $truncated=true;
    }
}
$totals['net_verified_irr']=$totals['verified_irr']-$totals['refunded_irr'];
echo json_encode([
    'organization_id'=>$org,
    'summary'=>$counts,
    'amounts'=>$totals,
    'findings'=>$findings,
    'findings_truncated'=>$truncated,
    'read_only'=>true
],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
