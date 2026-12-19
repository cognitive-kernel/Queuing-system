<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

/** Route manager-booking requests after authorization and delegate each responsibility. */
final class ManageBookingsController implements Controller
{
    public function __construct(private readonly Database $database)
    {
    }

    public function render(Request $request, string &$title): void
    {
        $org = (int) ($_GET['org'] ?? 0);
        \requireManage($org);
        \findOrg($org);

        if ($request->method === 'POST') {
            (new ManageBookingsPostController($this->database))->handle($org);
        }

        (new ManageBookingsReadController($this->database))->render($org);
    }
}
