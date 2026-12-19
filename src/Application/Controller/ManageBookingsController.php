<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

/** Route manager-booking requests after authorization and delegate each responsibility. */
final class ManageBookingsController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $org = (int) ($_GET['org'] ?? 0);
        \requireManage($org);
        \findOrg($org);

        if ($request->method === 'POST') {
            (new ManageBookingsPostController())->handle($org);
        }

        (new ManageBookingsReadController())->render($org);
    }
}
