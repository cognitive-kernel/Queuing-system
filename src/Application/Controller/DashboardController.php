<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\CustomerBookingsRepository;
use Queue\Repository\PaymentHistoryRepository;
use Queue\Repository\SubscriptionRecordsRepository;
use Queue\Repository\SystemDashboardRepository;
use Queue\Service\CustomerTopUpPresentationService;

final class DashboardController implements Controller
{
    public function __construct(private readonly Database $database)
    {
    }

    public function render(Request $request, string &$title): void
    {
        $u = \requireUser($this->database);
        $title = 'داشبورد';

        $organizations = \managingOrgs((int) $u['id'], $this->database);
        $operatorOrganizations = \operatorOrganizations((int) $u['id'], $this->database);

        $subscriptionCompanies = (new SubscriptionRecordsRepository($this->database))
            ->companies((int) $u['id']);

        if ((int) $u['is_superadmin']) {
            $metrics = (new SystemDashboardRepository($this->database))
                ->systemDashboardMetrics();
            require dirname(__DIR__, 2) . '/views/system-dashboard.php';
            return;
        }

        $bookings = new CustomerBookingsRepository($this->database);
        $rows = $bookings->forCustomer((int) $u['id']);
        $queuePositions = $bookings->queuePositions((int) $u['id']);

        (new CustomerTopUpPresentationService($this->database))->attach($rows);

        $paymentHistory = (new PaymentHistoryRepository($this->database))
            ->forCustomer((int) $u['id']);
        $managerPaymentView = false;
        require dirname(__DIR__, 2) . '/views/dashboard.php';
    }
}
