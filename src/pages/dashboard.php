<?php
declare(strict_types=1);
  $u=requireUser();$title='داشبورد';
require_once dirname(__DIR__).'/repositories/customer-bookings.php';
$organizations=managingOrgs((int)$u['id']);
require_once dirname(__DIR__).'/repositories/subscriptions.php';
$subscriptionCompanies=subscriptionCompanies((int)$u['id']);
$rows=[];
if ((int)$u['is_superadmin']) {
    require_once dirname(__DIR__).'/repositories/dashboard.php';
    $metrics=systemDashboardMetrics();
    require dirname(__DIR__).'/views/system-dashboard.php';
    return;
}
$rows=customerBookings((int)$u['id']);
require_once dirname(__DIR__).'/repositories/customer-topups.php';
attachCustomerTopUpBalances($rows);
if(config('PAYMENT_ENABLED','0')==='1'){
    $financial=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(db()));
    $now=new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran'));
    foreach($rows as &$bookingRow){
        $bookingRow['topup_due']=0;
        if($bookingRow['status']!=='confirmed'||(int)$bookingRow['fee_irr']<1)continue;
        $start=new \DateTimeImmutable(
            $bookingRow['slot_date'].' '.$bookingRow['start_time'],
            new \DateTimeZone('Asia/Tehran')
        );
        if($start>$now){
            $balance=$financial->balance((int)$bookingRow['id'],(int)$bookingRow['fee_irr']);
            $bookingRow['topup_due']=(int)$balance['balance_irr'];
        }
    }
    unset($bookingRow);
}

require_once dirname(__DIR__).'/repositories/payment-history.php';
$paymentHistory=customerPaymentHistory((int)$u['id']);
$managerPaymentView=false;
require dirname(__DIR__).'/views/dashboard.php';
