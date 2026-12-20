<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Http\\Request;
use Queue\\Infrastructure\\Database;
use Queue\\Repository\\BookingRepository;
use Queue\\Service\\BookingMutationService;

final class CancelController implements Controller
{
    public function __construct(private readonly \\Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        if ($request->method !== 'POST') {
            \\abort(405, 'روش غیرمجاز');
        }
        $u = \\requireUser();
        \\checkCsrf();
        \\rateLimit('cancel-customer', 30, 600, (string) $u['id']);

        $database = ($this->databaseFactory)();
        if (!$database instanceof Database) {
            throw new \\LogicException('Cancellation database factory must return Database');
        }
        $service = new BookingMutationService(
            $database,
            new BookingRepository($database),
            \\availableSlots(...),
            \\audit(...)
        );
        $service->cancelCustomerBooking((int) ($_POST['booking_id'] ?? 0), (int) $u['id']);
        \\flash('ok', 'نوبت لغو شد.');
        \\redirect(\\route('dashboard'));
    }
}
