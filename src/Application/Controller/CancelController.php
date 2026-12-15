<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class CancelController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        require_once dirname(__DIR__, 2) . '/services/customer-cancellation.php';

        if ($request->method !== 'POST') {
            \abort(405, 'روش غیرمجاز');
        }
        $u = \requireUser();
        \checkCsrf();
        \rateLimit('cancel-customer', 30, 600, (string) $u['id']);
        \cancelCustomerBooking((int) ($_POST['booking_id'] ?? 0), (int) $u['id']);
        \flash('ok', 'نوبت لغو شد.');
        \redirect(\route('dashboard'));
    }
}
