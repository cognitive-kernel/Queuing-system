<?php
declare(strict_types=1);
  $u=requireUser();$title='داشبورد';
require_once dirname(__DIR__).'/repositories/customer-bookings.php';
$organizations=managingOrgs((int)$u['id']);
$operatorOrganizations=operatorOrganizations((int)$u['id']);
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
$queuePositions=customerQueuePositions((int)$u['id']);
require_once dirname(__DIR__).'/repositories/customer-topups.php';
attachCustomerTopUpBalances($rows);
require_once dirname(__DIR__).'/repositories/payment-history.php';
$paymentHistory=customerPaymentHistory((int)$u['id']);
$managerPaymentView=false;
require dirname(__DIR__).'/views/dashboard.php';
