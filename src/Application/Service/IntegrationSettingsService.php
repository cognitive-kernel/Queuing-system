<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\IntegrationPolicyRepository;
use Queue\Repository\IntegrationsRepository;

/** M01: module-owned IntegrationSettingsService for independent service contracts. */
final class IntegrationSettingsService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self {return new self(new Database(\\db()));}

public function save(int $org,array $input): void {
    \requireManage($org);
    $sms=$input['sms_provider']??null;$pay=$input['payment_provider']??null;$mode=$input['booking_mode']??null;
    $percent=filter_var($input['deposit_percent']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
    $sender=$input['sms_sender']??'';$key=$input['sms_key']??'';$merchant=$input['merchant']??'';
    if(!in_array($sms,['inherit','disabled','kavenegar'],true)||!in_array($pay,['inherit','disabled','zarinpal'],true)||!in_array($mode,['inherit','free','deposit','full'],true)||$percent===false||!is_string($sender)||!preg_match('/^[0-9]{0,40}$/D',$sender)||!is_string($key)||!is_string($merchant))\abort(422,'تنظیمات نامعتبر');
    $context=(new IntegrationPolicyRepository($this->database))->context($org);
    if($context['parent_id']!==null){
        if($context['parent_sms_policy']==='central' && ($sms!=='inherit'||$key!==''))\abort(403,'سرویس پیامکی متمرکز است.');
        if($context['parent_payment_policy']==='central' && ($pay!=='inherit'||$merchant!==''))\abort(403,'درگاه پرداخت متمرکز است.');
        if($context['parent_sms_policy']==='independent' && $sms==='inherit')\abort(422,'سرویس پیامکی مستقل انتخاب کنید.');
        if($context['parent_payment_policy']==='independent' && $pay==='inherit')\abort(422,'درگاه مستقل انتخاب کنید.');
    }
    $integrations=new IntegrationsRepository($this->database);\n    $old=$integrations->settings($org);
    if($key!==''&&!preg_match('/^[A-Za-z0-9]{20,200}$/D',$key))\abort(422,'کلید پیامکی نامعتبر');
    if($merchant!==''&&!preg_match('/^[a-fA-F0-9]{8}-(?:[a-fA-F0-9]{4}-){3}[a-fA-F0-9]{12}$/D',$merchant))\abort(422,'شناسه پذیرنده نامعتبر');
    if(($sms==='kavenegar'&&$key===''&&!$old['sms_saved'])||($pay==='zarinpal'&&$merchant===''&&!$old['payment_saved']))\abort(422,'اطلاعات سرویس را وارد کنید.');
    $integrations->persist($org,[$sms,$sender,$pay,$mode,$percent,$key===''?null:\Queue\Security\IntegrationSecret::encrypt($key,$org,'sms'),$merchant===''?null:\Queue\Security\IntegrationSecret::encrypt($merchant,$org,'payment')]);
}

}
