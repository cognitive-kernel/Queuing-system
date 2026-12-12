<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/repositories/integration-policy.php';
function saveChildIntegrationPolicy(int $org,array $input): void
{
    requireManage($org);
    $context=integrationPolicyContext($org);
    if($context['parent_id']!==null)abort(403,'فقط شرکت مادر مجاز است.');
    $sms=$input['sms_child_policy']??null;$payment=$input['payment_child_policy']??null;
    if(!in_array($sms,['central','independent','mixed'],true)||!in_array($payment,['central','independent','mixed'],true))abort(422,'سیاست نامعتبر');
    db()->beginTransaction();
    try{
        query('INSERT INTO organization_integrations(organization_id,sms_child_policy,payment_child_policy) VALUES(?,?,?) ON DUPLICATE KEY UPDATE sms_child_policy=VALUES(sms_child_policy),payment_child_policy=VALUES(payment_child_policy)',[$org,$sms,$payment]);
        audit('organization.integration_policy',$org,['sms'=>$sms,'payment'=>$payment]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
