<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Closure;
use Queue\\Http\\Request;
use Queue\\Infrastructure\\Database;

final class AdminController implements Controller
{
    private ?Database $database = null;

    public function __construct(private readonly Closure $databaseFactory)
    {
    }

    private function database(): Database
    {
        return $this->database ??= ($this->databaseFactory)();
    }

    public function render(Request $request, string &$title): void
    {
        $module = 'admin';
        superadmin();

        $subscriptionRecords = null;
        $subscriptionAdmin = null;
        $title = 'مدیریت سایت';

        if ($request->method === 'GET' && isset($_GET['refund_receipt'])) {
            $id = filter_var($_GET['refund_receipt'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) {
                abort(404, 'رسید یافت نشد.');
            }

            $refund = ($subscriptionRecords ??= new \\Queue\\Repository\\SubscriptionRecordsRepository($this->database()))->refundReceipt($id, 0);
            $receiptBack = route('admin', ['receipt' => $refund['payment_id']]);
            $title = 'رسید استرداد اشتراک';
            require dirname(__DIR__, 2) . '/views/partials/subscription-refund-receipt.php';
            return;
        }

        if ($request->method === 'GET' && isset($_GET['receipt'])) {
            $id = filter_var($_GET['receipt'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) {
                abort(404, 'رسید یافت نشد.');
            }

            $subscriptionRecords ??= new \\Queue\\Repository\\SubscriptionRecordsRepository($this->database());
            $receipt = $subscriptionRecords->receipt($id, 0);
            $refundReceipts = $subscriptionRecords->refundReceipts($id, 0);
            $refundRoute = 'admin';
            $refundRouteParams = [];
            $receiptBack = route('admin');
            $title = 'رسید اشتراک';
            require dirname(__DIR__, 2) . '/views/partials/subscription-receipt.php';
            return;
        }

        $subscriptionPeriod = \\Queue\\Domain\\SubscriptionPeriod::fromInput($_GET);
        if ($request->method === 'GET' && in_array($_GET['export'] ?? '', ['subscriptions', 'subscription-refunds'], true)) {
            rateLimit('subscription-export', 10, 600);
            ($subscriptionAdmin ??= new \\Queue\\Service\\SubscriptionAdministrationService($this->database()))->exportPayments($_GET['export'] === 'subscription-refunds', $subscriptionPeriod);
        }

        if ($request->method === 'POST') {
            (new AdminPostController(fn (): Database => $this->database()))->handle();
            return;
        }

        $database = $this->database();
        $orgs = (new \\Queue\\Repository\\OrganizationDirectoryRepository($database))->adminOrganizations();
        $subscriptionRecords ??= new \\Queue\\Repository\\SubscriptionRecordsRepository($database);
        $subscriptionPlans = $subscriptionRecords->plans();
        $subscriptionRevenue = $subscriptionRecords->revenue($subscriptionPeriod);
        $subscriptionAdminHistory = $subscriptionRecords->adminHistory($subscriptionPeriod);
        require dirname(__DIR__, 2) . '/views/admin.php';
    }
}
