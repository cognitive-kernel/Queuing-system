<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class CancelController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}
    public function render(Request $request, string &$title): void
    {

        if ($request->method !== 'POST') {
            \abort(405, 'روش غیرمجاز');
        }
        $u = \requireUser();
        \checkCsrf();
        \rateLimit('cancel-customer', 30, 600, (string) $u['id']);
        $database = ($this->databaseFactory)();
        $service = new \Queue\Service\BookingMutationService(
            $database,
            new \Queue\Repository\BookingRepository($database),
            \availableSlots(...),
            \audit(...)
        );
        $service->cancelCustomerBooking((int) ($_POST['booking_id'] ?? 0), (int) $u['id']);
        \flash('ok', 'نوبت لغو شد.');
        \redirect(\route('dashboard'));
    }
}
