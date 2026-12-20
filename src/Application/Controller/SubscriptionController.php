<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Payment\ZarinpalGateway;
use Queue\Repository\SubscriptionRecordsRepository;
use Queue\Service\SubscriptionService;

final class SubscriptionController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        $u = \requireUser();
        $title = 'تمدید اشتراک';
        $org = (int) ($_GET['org'] ?? 0);
        $months = null;
        $amount = null;

        if ($request->method === 'POST') {
            \checkCsrf();
            \rateLimit('subscription', 10, 600, (string) $u['id']);
            $months = filter_var($_POST['months'] ?? null, FILTER_VALIDATE_INT);
            $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($months, [1, 3, 6, 12], true) || !$amount || $amount < 0) {
                \abort(422, 'پلن نامعتبر است.');
            }
        }

        $database = ($this->databaseFactory)();
        if (!$database instanceof Database) {
            throw new \LogicException('Subscription database factory must return Database');
        }
        $subscriptionRecords = new SubscriptionRecordsRepository($database);
        $companies = $subscriptionRecords->companies((int) $u['id']);
        $company = null;
        foreach ($companies as $c) {
            if ((int) $c['id'] === $org) {
                $company = $c;
            }
        }
        if (!$company) {
            \abort(403, 'دسترسی ندارید.');
        }

        if ($request->method === 'POST') {
            $service = new SubscriptionService($database, new ZarinpalGateway());
            \redirect($service->start($org, (int) $u['id'], (int) $months, (int) $amount));
        }

        if (isset($_GET['refund_receipt'])) {
            if ($request->method !== 'GET') \abort(405, 'روش نامعتبر.');
            $id = filter_var($_GET['refund_receipt'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) \abort(404, 'رسید یافت نشد.');
            $refund = $subscriptionRecords->refundReceipt($id, (int) $u['id'], $org);
            $receiptBack = \route('subscription', ['org' => $org, 'receipt' => $refund['payment_id']]);
            $title = 'رسید استرداد اشتراک';
            require dirname(__DIR__, 2) . '/views/partials/subscription-refund-receipt.php';
            return;
        }
        if (isset($_GET['receipt'])) {
            if ($request->method !== 'GET') \abort(405, 'روش نامعتبر.');
            $id = filter_var($_GET['receipt'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) \abort(404, 'رسید یافت نشد.');
            $receipt = $subscriptionRecords->receipt($id, (int) $u['id'], $org);
            $refundReceipts = $subscriptionRecords->refundReceipts($id, (int) $u['id'], $org);
            $refundRoute = 'subscription';
            $refundRouteParams = ['org' => $org];
            $receiptBack = \route('subscription', ['org' => $org]);
            $title = 'رسید اشتراک';
            require dirname(__DIR__, 2) . '/views/partials/subscription-receipt.php';
            return;
        }
        $plans = $subscriptionRecords->plans();
        $history = $subscriptionRecords->history($org, (int) $u['id']);
        require dirname(__DIR__, 2) . '/views/subscription.php';
    }
}
