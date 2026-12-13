<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/repositories/sms-templates.php';

function saveSmsTemplates(int $org,array $input): void
{
    requireManage($org);
    $templates=[];
    foreach (\Queue\Domain\NotificationTemplate::DEFAULTS as $event=>$default) {
        $value=$input[$event]??null;
        if (!is_string($value) || !\Queue\Domain\NotificationTemplate::valid($event,trim($value))) abort(422,'قالب پیامک یا متغیرهای الزامی نامعتبر است.');
        $templates[$event]=trim($value);
    }
    persistSmsTemplates($org,$templates);
}
