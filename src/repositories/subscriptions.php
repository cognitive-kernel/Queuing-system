<?php
declare(strict_types=1);
function subscriptionCompanies(int $user): array {
    return query("SELECT o.id,o.name,o.valid_from,o.valid_until,o.manual_enabled,o.is_active FROM organizations o JOIN organization_users u ON u.organization_id=o.id WHERE o.parent_id IS NULL AND u.user_id=? AND u.role='manager' ORDER BY o.name",[$user])->fetchAll();
}
function subscriptionPlans(): array {
    return query('SELECT months,price_irr,active FROM subscription_plans ORDER BY months')->fetchAll();
}
function subscriptionHistory(int $org,int $user): array {
    return query("SELECT p.months,p.amount_irr,p.status,p.paid_at,p.extended_until,p.provider_reference FROM subscription_payments p JOIN organization_users u ON u.organization_id=p.organization_id WHERE p.organization_id=? AND u.user_id=? AND u.role='manager' ORDER BY p.id DESC LIMIT 100",[$org,$user])->fetchAll();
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

function subscriptionRevenue(): array {
    superadmin();
    return query("SELECT months,COUNT(*) AS payment_count,COALESCE(SUM(amount_irr),0) AS amount_irr FROM subscription_payments WHERE paid_at IS NOT NULL AND provider_reference IS NOT NULL GROUP BY months ORDER BY months")->fetchAll();
}
function subscriptionAdminHistory(): array {
    superadmin();
    return query("SELECT p.id,(p.authority IS NOT NULL) AS can_retry,o.name,p.months,p.amount_irr,p.status,p.created_at,p.paid_at,p.provider_reference,p.previous_until,p.extended_until FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id ORDER BY p.id DESC LIMIT 200")->fetchAll();
}
