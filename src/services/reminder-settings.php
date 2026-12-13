<?php
declare(strict_types=1);
function reminderMinutes(int $org): int {
    requireManage($org);
    return (int)query('SELECT minutes_before FROM organization_reminders WHERE organization_id=?',[$org])->fetchColumn();
}
function saveReminderSettings(int $org,mixed $value): void {
    requireManage($org);
    $minutes=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10080]]);
    if($minutes===false)abort(422,'زمان یادآوری نامعتبر است.');
    query('INSERT INTO organization_reminders(organization_id,minutes_before) VALUES(?,?) ON DUPLICATE KEY UPDATE minutes_before=VALUES(minutes_before)',[$org,$minutes]);
    audit('organization.reminder_settings',$org,['minutes'=>$minutes]);
}
