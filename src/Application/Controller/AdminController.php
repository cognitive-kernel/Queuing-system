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
        if($request->method==='GET' && in_array($_GET['export']??'',['subscriptions','subscription-refunds'],true)){
            rateLimit('subscription-export',10,600);
            ($subscriptionAdmin ??= \Queue\Service\SubscriptionAdministrationService::fromCurrentConnection())->exportPayments($_GET['export']==='subscription-refunds',$subscriptionPeriod);
        }
        if($request->method==='POST'){
            (new AdminPostController())->handle();
            return;
        }
        $orgs=\Queue\Repository\OrganizationDirectoryRepository::fromCurrentConnection()->adminOrganizations();
        $subscriptionPlans=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->plans();
        $subscriptionRevenue=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->revenue($subscriptionPeriod);
        $subscriptionAdminHistory=($subscriptionRecords ??= \Queue\Repository\SubscriptionRecordsRepository::fromCurrentConnection())->adminHistory($subscriptionPeriod);
        require dirname(__DIR__, 2).'/views/admin.php';
    }
}
