<?php
declare(strict_types=1);
function integrationSettings(int $org): array {
    requireManage($org);
    return query('SELECT sms_provider,sms_sender,payment_provider,booking_mode,deposit_percent,sms_secret IS NOT NULL AS sms_saved,payment_secret IS NOT NULL AS payment_saved FROM organization_integrations WHERE organization_id=?',[$org])->fetch() ?: ['sms_provider'=>'inherit','sms_sender'=>'','payment_provider'=>'inherit','booking_mode'=>'inherit','deposit_percent'=>30,'sms_saved'=>0,'payment_saved'=>0];
}
function persistIntegrationSettings(int $org,array $v): void {
    db()->beginTransaction();
    try {
        query('INSERT INTO organization_integrations(organization_id,sms_provider,sms_sender,payment_provider,booking_mode,deposit_percent,sms_secret,payment_secret) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE sms_provider=VALUES(sms_provider),sms_sender=VALUES(sms_sender),payment_provider=VALUES(payment_provider),booking_mode=VALUES(booking_mode),deposit_percent=VALUES(deposit_percent),sms_secret=COALESCE(VALUES(sms_secret),sms_secret),payment_secret=COALESCE(VALUES(payment_secret),payment_secret)',[$org,...$v]);
        audit('organization.integrations.updated',$org);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
