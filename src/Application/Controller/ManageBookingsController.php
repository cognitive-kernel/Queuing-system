<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class ManageBookingsController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        \manageBooking((int) ($_GET['org'] ?? 0));
    }
}
