<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\IntegrationPolicyRepository;
use Queue\Repository\OrganizationProfileRepository;
use Queue\Repository\ReminderSettingsRepository;
use Queue\Repository\SmsTemplatesRepository;
use Queue\Repository\SocialLinksRepository;

/** M01: module-owned OrganizationManagementService for independent service contracts. */
final class OrganizationManagementService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self {return new self(new Database(\db()));}

public function execute(int $org, string $action, array $input, array $uploads): string
{
    \requireManage($org);
   if($action==='tariff_create'){
    (new \Queue\Repository\TariffsRepository($this->database))->create($org,$input);return 'نسخه تعرفه ثبت شد.';
   }elseif($action==='scheduling_policy'){
    (new \Queue\Repository\SchedulingPolicyRepository($this->database))->save($org,$input);return 'قواعد زمان‌بندی ذخیره شد.';
   }elseif($action==='integration_policy'){
    (new \Queue\Service\ChildIntegrationPolicyService($this->database,new IntegrationPolicyRepository($this->database)))->save($org,$input);return 'سیاست زیرمجموعه‌ها ذخیره شد.';
   }elseif($action==='integrations'){
    (new IntegrationSettingsService($this->database))->save($org,$input);return 'تنظیمات سرویس‌ها ذخیره شد.';
   }elseif($action==='reminder_settings'){
    (new \Queue\Service\ReminderSettingsService(new ReminderSettingsRepository($this->database)))->save($org,$input['minutes_before']??null);return 'زمان یادآوری ذخیره شد.';
   }elseif($action==='sms_templates'){
    $values=$input['sms_templates']??null;
    if(!is_array($values))\abort(422,'اطلاعات نامعتبر');
    (new \Queue\Service\SmsTemplatesService(new SmsTemplatesRepository($this->database)))->save($org,$values);return 'قالب پیامک ذخیره شد.';
   }elseif($action==='public_profile'){
    $values=$input['public_profile']??null;if(!is_array($values))\abort(422,'اطلاعات نامعتبر');
    (new \Queue\Service\OrganizationProfileService(new OrganizationProfileRepository($this->database)))->save($org,$values);return 'مشخصات عمومی ذخیره شد.';
   }elseif($action==='social_links'){
    $values=$input['social']??null;if(!is_array($values))\abort(422,'اطلاعات نامعتبر');
    (new \Queue\Service\SocialLinksService(
        new SocialLinksRepository($this->database)
    ))->save($org,$values);return 'شبکه‌های اجتماعی ذخیره شدند.';
   }elseif($action==='profile'){
    $name=trim((string)($input['name']??''));$desc=trim((string)($input['description']??''));
    if(mb_strlen($name)<2||mb_strlen($name)>150||mb_strlen($desc)>2000)\abort(422,'اطلاعات نامعتبر');
    (new \Queue\Repository\OrganizationDirectoryRepository($this->database))->updateIdentity($org,$name,$desc);
   }elseif($action==='logo'){
    (new \Queue\Service\OrganizationLogoService($this->database))->save($org,$uploads['logo']??null);
   }elseif($action==='weekly'||$action==='override'){
    $rules=new \Queue\Repository\ScheduleRulesRepository($this->database);
    $start=(string)($input['start']??'');$end=(string)($input['end']??'');$mins=(int)($input['minutes']??0);$cap=(int)($input['capacity']??0);$price=(string)($input['price']??'');
    if($action==='weekly'){
     $day=(int)($input['weekday']??-1);if($day<0||$day>6)\abort(422,'روز نامعتبر');\rule($start,$end,$mins,$cap,$price);
     $rules->insertWeeklyRule($org,$day,$start,$end,$mins,$cap,$price);
    }else{
     $date=(string)($input['date']??'');$closed=isset($input['closed'])?1:0;
     if(!\validDate($date)||$date<date('Y-m-d'))\abort(422,'تاریخ نامعتبر');
     if(!$closed)\rule($start,$end,$mins,$cap,$price);
     $rules->upsertDateOverride($org,$date,$closed,$start,$end,$mins,$cap,$price);
    }
   }elseif($action==='delete_weekly'){
    (new \Queue\Repository\ScheduleRulesRepository($this->database))->deleteWeeklyRule($org,(int)($input['id']??0));
   }else \abort(400,'عملیات نامعتبر');
   \audit('organization.'.$action,$org);return 'ذخیره شد؛ رزروهای قبلی خودکار لغو نمی‌شوند.';
}

}
