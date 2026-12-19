<?php
declare(strict_types=1);

namespace Queue\\Controller;

final class AdminPostController
{
    public function handle(): void
    {
        checkCsrf();
        rateLimit('admin',60,3600);
        $action=(string)($_POST['action']??'');
        $subscriptionRecords=null;
        $subscriptionAdmin=null;
        if($action==='org'){
            $name=trim((string)($_POST['name']??''));
            $slug=strtolower(trim((string)($_POST['slug']??'')));
            $parent=(int)($_POST['parent']??0);
            if(mb_strlen($name)<2||mb_strlen($name)>150||!preg_match('/^[a-z0-9-]{3,110}$/D',$slug))abort(422,'نام یا شناسه نامعتبر');
            \\Queue\\Service\\SiteAdministrationService::fromCurrentConnection()->createOrganization($name,$slug,$parent);
        }elseif($action==='manager'){
            $name=trim((string)($_POST['username']??''));
            $first=trim((string)($_POST['first']??''));
            $last=trim((string)($_POST['last']??''));
            $pass=(string)($_POST['password']??'');
            $org=(int)($_POST['org']??0);
            if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$name)||mb_strlen($first)<2||mb_strlen($last)<2||mb_strlen($first)>90||mb_strlen($last)>90||(strlen($pass)<12||strlen($pass)>72))abort(422,'اطلاعات مدیر نامعتبر');
            \\Queue\\Service\\SiteAdministrationService::fromCurrentConnection()->createManager($name,$first,$last,$pass,$org);
        }elseif($action==='subscription_refund'){
            ($subscriptionAdmin ??= \\Queue\\Service\\SubscriptionAdministrationService::fromCurrentConnection())->recordRefund($_POST);
        }elseif($action==='subscription_attach_authority'){
            ($subscriptionAdmin ??= \\Queue\\Service\\SubscriptionAdministrationService::fromCurrentConnection())->attachAuthority($_POST);
        }elseif($action==='subscription_retry'){
            $id=filter_var($_POST['payment_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(422,'شناسه نامعتبر');
            try{$ok=($subscriptionAdmin ??= \\Queue\\Service\\SubscriptionAdministrationService::fromCurrentConnection())->retryPayment($id);}catch(\\Throwable $e){$ok=false;}
            audit('subscription.retry',null,['payment_id'=>$id,'confirmed'=>$ok]);
            flash($ok?'ok':'error',$ok?'پرداخت تأیید شد.':'پرداخت هنوز نیازمند بررسی است.');
            redirect(route('admin'));
        }elseif($action==='subscription_plan'){
            ($subscriptionRecords ??= \\Queue\\Repository\\SubscriptionRecordsRepository::fromCurrentConnection())->savePlan($_POST);
        }elseif($action==='validity'){
            \\Queue\\Repository\\OrganizationDirectoryRepository::fromCurrentConnection()->saveValidity((int)($_POST['org']??0),$_POST);
        }elseif($action==='toggle'){
            $org=(int)($_POST['org']??0);
            \\Queue\\Service\\SiteAdministrationService::fromCurrentConnection()->toggleOrganization($org);
        }else{
            abort(400,'عملیات نامعتبر');
        }
        flash('ok','تغییرات ثبت شد.');
        redirect(route('admin'));
    }
}
