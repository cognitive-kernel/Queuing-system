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

        $organizations = \managingOrgs((int) $u['id']);
        $operatorOrganizations = \operatorOrganizations((int) $u['id']);

        require_once dirname(__DIR__, 2) . '/repositories/subscriptions.php';
        $subscriptionCompanies = \subscriptionCompanies((int) $u['id']);

        $rows = [];
        if ((int) $u['is_superadmin']) {
            $metrics = \Queue\Repository\SystemDashboardRepository::fromCurrentConnection()->systemDashboardMetrics();
            require dirname(__DIR__, 2) . '/views/system-dashboard.php';
            return;
        }

        $rows = \Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->forCustomer((int) $u['id']);
        $queuePositions = \Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions((int) $u['id']);

        \Queue\Service\CustomerTopUpPresentationService::attach($rows);

        $paymentHistory = \Queue\Repository\PaymentHistoryRepository::fromCurrentConnection()->forCustomer((int) $u['id']);
        $managerPaymentView = false;
        require dirname(__DIR__, 2) . '/views/dashboard.php';
    }
}
