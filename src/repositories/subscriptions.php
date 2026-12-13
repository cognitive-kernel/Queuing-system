<?php
declare(strict_types=1);
function subscriptionCompanies(int $user): array {
    return query("SELECT o.id,o.name,o.valid_from,o.valid_until,o.manual_enabled,o.is_active FROM organizations o JOIN organization_users u ON u.organization_id=o.id WHERE o.parent_id IS NULL AND u.user_id=? AND u.role='manager' ORDER BY o.name",[$user])->fetchAll();
}
function subscriptionPlans(): array {
    return query('SELECT months,price_irr,active FROM subscription_plans ORDER BY months')->fetchAll();
}
function subscriptionHistory(int $org,int $user): array {
    return query("SELECT p.id,p.months,p.amount_irr,p.status,p.paid_at,p.extended_until,p.provider_reference FROM subscription_payments p JOIN organization_users u ON u.organization_id=p.organization_id WHERE p.organization_id=? AND u.user_id=? AND u.role='manager' ORDER BY p.id DESC LIMIT 100",[$org,$user])->fetchAll();
}
function saveSubscriptionPlan(array $input): void {
    superadmin();
    $months=filter_var($input['months']??null,FILTER_VALIDATE_INT);
    $price=filter_var($input['price_irr']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
    $active=isset($input['active'])?1:0;
    if(!in_array($months,[1,3,6,12],true)||$price===false||($active&&$price===0))abort(422,'پلن یا قیمت نامعتبر است.');
    query('UPDATE subscription_plans SET price_irr=?,active=? WHERE months=?',[$price,$active,$months]);
    audit('subscription.plan_updated',null,['months'=>$months,'price_irr'=>$price,'active'=>$active]);
}

require_once __DIR__.'/subscription-period.php';
function subscriptionRevenue(array $period): array {
    superadmin();
    [$paid,$pp]=subscriptionPeriodWhere('p.paid_at',$period);
    [$refund,$rp]=subscriptionPeriodWhere('r.recorded_at',$period);
    return query("SELECT months,SUM(payment_count) AS payment_count,SUM(gross) AS amount_irr,SUM(refunded) AS refunded_irr,SUM(gross)-SUM(refunded) AS net_irr FROM (SELECT p.months,COUNT(*) AS payment_count,SUM(p.amount_irr) AS gross,0 AS refunded FROM subscription_payments p WHERE p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL $paid GROUP BY p.months UNION ALL SELECT p.months,0,0,SUM(r.amount_irr) FROM subscription_refunds r JOIN subscription_payments p ON p.id=r.payment_id WHERE 1=1 $refund GROUP BY p.months) ledger GROUP BY months ORDER BY months",array_merge($pp,$rp))->fetchAll();
}
function subscriptionAdminHistory(array $period): array {
    superadmin();
    [$where,$params]=subscriptionPeriodWhere('p.created_at',$period);
    return query("SELECT p.id,(p.authority IS NULL AND p.status='review' AND p.paid_at IS NULL AND p.created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)) AS can_attach_authority,(p.authority IS NOT NULL AND p.paid_at IS NULL) AS can_retry, (SELECT COALESCE(SUM(r.amount_irr),0) FROM subscription_refunds r WHERE r.payment_id=p.id) AS refunded_irr,o.name,p.months,p.amount_irr,p.status,p.created_at,p.paid_at,p.provider_reference,p.previous_until,p.extended_until FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id WHERE 1=1 $where ORDER BY p.id DESC LIMIT 200",$params)->fetchAll();
}

function subscriptionReceipt(int $id,int $user,?int $org=null): array {
    $sql="SELECT p.id,p.organization_id,r.company_name AS name,r.months,r.amount_irr,r.paid_at,r.provider_reference,r.previous_until,r.extended_until,r.captured_at,r.historical_backfill FROM subscription_payments p JOIN subscription_receipts r ON r.payment_id=p.id WHERE p.id=? AND p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL";
    $params=[$id];
    if($org===null){superadmin();}else{
        $sql.=" AND p.organization_id=? AND EXISTS (SELECT 1 FROM organization_users u WHERE u.organization_id=p.organization_id AND u.user_id=? AND u.role='manager')";
        $params[]=$org;$params[]=$user;
    }
    $row=query($sql,$params)->fetch();
    if(!$row)abort(404,'رسید یافت نشد.');
    return $row;
}

function subscriptionRefundReceipts(int $payment,int $user,?int $org=null): array {
    $receipt=subscriptionReceipt($payment,$user,$org);
    return query('SELECT id,amount_irr,external_reference,reason,recorded_at FROM subscription_refunds WHERE payment_id=? ORDER BY id',[$receipt['id']])->fetchAll();
}
function subscriptionRefundReceipt(int $id,int $user,?int $org=null): array {
    if($org===null)superadmin();
    $sql='SELECT r.id,r.payment_id,r.amount_irr,r.external_reference,r.reason,r.recorded_at,s.company_name,s.historical_backfill FROM subscription_refunds r JOIN subscription_payments p ON p.id=r.payment_id JOIN subscription_receipts s ON s.payment_id=p.id WHERE r.id=?';
    $params=[$id];
    if($org!==null){
        $sql.=" AND p.organization_id=? AND EXISTS (SELECT 1 FROM organization_users u WHERE u.organization_id=p.organization_id AND u.user_id=? AND u.role='manager')";
        $params[]=$org;$params[]=$user;
    }
    $row=query($sql,$params)->fetch();
    if(!$row)abort(404,'رسید استرداد یافت نشد.');
    return $row;
}
