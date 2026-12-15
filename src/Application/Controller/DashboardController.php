<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class DashboardController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $u = \requireUser();
        $title = 'داشبورد';

        require_once dirname(__DIR__, 2) . '/repositories/customer-bookings.php';
        $organizations = \managingOrgs((int) $u['id']);
        $operatorOrganizations = \operatorOrganizations((int) $u['id']);

        require_once dirname(__DIR__, 2) . '/repositories/subscriptions.php';
        $subscriptionCompanies = \subscriptionCompanies((int) $u['id']);

        $rows = [];
        if ((int) $u['is_superadmin']) {
            require_once dirname(__DIR__, 2) . '/repositories/dashboard.php';
            $metrics = \systemDashboardMetrics();
            require dirname(__DIR__, 2) . '/views/system-dashboard.php';
            return;
        }

        $rows = \customerBookings((int) $u['id']);
        $queuePositions = \customerQueuePositions((int) $u['id']);

        require_once dirname(__DIR__, 2) . '/repositories/customer-topups.php';
        \attachCustomerTopUpBalances($rows);

        require_once dirname(__DIR__, 2) . '/repositories/payment-history.php';
        $paymentHistory = \customerPaymentHistory((int) $u['id']);
        $managerPaymentView = false;
        require dirname(__DIR__, 2) . '/views/dashboard.php';
    }
}
