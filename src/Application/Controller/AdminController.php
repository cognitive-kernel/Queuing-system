<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class AdminController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $module = 'admin';
          superadmin();
          // Resolve database-backed services only after validating the requested action.
          $subscriptionRecords=null;
          $subscriptionAdmin=null;
          $title='مدیریت سایت';
          if($request->method==='GET' && isset($_GET['refund_receipt'])){
            $id=filter_var($_GET['refund_receipt'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(404,'رسید یافت نشد.');
            $refund=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->refundReceipt($id,0);
            $receiptBack=route('admin',['receipt'=>$refund['payment_id']]);
            $title='رسید استرداد اشتراک';
            require dirname(__DIR__, 2).'/views/partials/subscription-refund-receipt.php';
            return;
          }
          if($request->method==='GET' && isset($_GET['receipt'])){
            $id=filter_var($_GET['receipt'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(404,'رسید یافت نشد.');
            $receipt=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->receipt($id,0);
            $refundReceipts=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->refundReceipts($id,0);
            $refundRoute='admin';$refundRouteParams=[];
            $receiptBack=route('admin');
            $title='رسید اشتراک';
            require dirname(__DIR__, 2).'/views/partials/subscription-receipt.php';
            return;
          }
          $subscriptionPeriod=\Queue\Domain\SubscriptionPeriod::fromInput($_GET);
          if($request->method==='GET' && in_array($_GET['export']??'',['subscriptions','subscription-refunds'],true)){rateLimit('subscription-export',10,600);($subscriptionAdmin ??= \Queue\Service\SubscriptionAdministrationService::fromCurrentConnection())->exportPayments($_GET['export']==='subscription-refunds',$subscriptionPeriod);}
          if($request->method==='POST'){
           checkCsrf();
           rateLimit('admin',60,3600);$action=(string)($_POST['action']??'');
           if($action==='org'){
            $name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$parent=(int)($_POST['parent']??0);
            if(mb_strlen($name)<2||mb_strlen($name)>150||!preg_match('/^[a-z0-9-]{3,110}$/D',$slug))abort(422,'نام یا شناسه نامعتبر');
            \Queue\Service\SiteAdministrationService::fromCurrentConnection()->createOrganization($name,$slug,$parent);
           }elseif($action==='manager'){
            $name=trim((string)($_POST['username']??''));$first=trim((string)($_POST['first']??''));$last=trim((string)($_POST['last']??''));$pass=(string)($_POST['password']??'');$org=(int)($_POST['org']??0);
            if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$name)||mb_strlen($first)<2||mb_strlen($last)<2||mb_strlen($first)>90||mb_strlen($last)>90||(strlen($pass)<12||strlen($pass)>72))abort(422,'اطلاعات مدیر نامعتبر');
            \Queue\Service\SiteAdministrationService::fromCurrentConnection()->createManager($name,$first,$last,$pass,$org);
           }elseif($action==='subscription_refund'){
            ($subscriptionAdmin ??= \Queue\Service\SubscriptionAdministrationService::fromCurrentConnection())->recordRefund($_POST);
           }elseif($action==='subscription_attach_authority'){
            ($subscriptionAdmin ??= \Queue\Service\SubscriptionAdministrationService::fromCurrentConnection())->attachAuthority($_POST);
           }elseif($action==='subscription_retry'){
            $id=filter_var($_POST['payment_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$id)abort(422,'شناسه نامعتبر');
            try{$ok=($subscriptionAdmin ??= \Queue\Service\SubscriptionAdministrationService::fromCurrentConnection())->retryPayment($id);}catch(\Throwable $e){$ok=false;}
            audit('subscription.retry',null,['payment_id'=>$id,'confirmed'=>$ok]);
            flash($ok?'ok':'error',$ok?'پرداخت تأیید شد.':'پرداخت هنوز نیازمند بررسی است.');redirect(route('admin'));
           }elseif($action==='subscription_plan'){
            ($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->savePlan($_POST);
           }elseif($action==='validity'){
            \Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->saveValidity((int)($_POST['org']??0),$_POST);
           }elseif($action==='toggle'){
            $org=(int)($_POST['org']??0);\Queue\Service\SiteAdministrationService::fromCurrentConnection()->toggleOrganization($org);
           }else abort(400,'عملیات نامعتبر');
           flash('ok','تغییرات ثبت شد.');redirect(route('admin'));
          }
          $orgs=\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->adminOrganizations();
          $subscriptionPlans=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->plans();
          $subscriptionRevenue=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->revenue($subscriptionPeriod);
          $subscriptionAdminHistory=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->adminHistory($subscriptionPeriod);
        require dirname(__DIR__, 2).'/views/admin.php';
    }
}
