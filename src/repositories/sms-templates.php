<?php
declare(strict_types=1);

function organizationSmsTemplates(int $org): array
{
    requireManage($org);
    return query('SELECT event_type,template FROM organization_sms_templates WHERE organization_id=?',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
}

function persistSmsTemplates(int $org,array $templates): void
{
    db()->beginTransaction();
    try {
        foreach ($templates as $event=>$template) {
            query('INSERT INTO organization_sms_templates(organization_id,event_type,template) VALUES(?,?,?) ON DUPLICATE KEY UPDATE template=VALUES(template)',[$org,$event,$template]);
        }
        audit('organization.sms_templates',$org);
        db()->commit();
    } catch (Throwable $e) {
        if(db()->inTransaction())db()->rollBack();
        throw $e;
    }
}
