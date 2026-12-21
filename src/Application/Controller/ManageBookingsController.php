<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

/** Route manager-booking requests after authorization and delegate each responsibility. */
final class ManageBookingsController implements Controller
{
    private ?Database $database = null;

    public function __construct(private readonly \Closure $databaseFactory)
    {
    }

    private function database(): Database
    {
        return $this->database ??= ($this->databaseFactory)();
    }

    public function render(Request $request, string &$title): void
    {
        $database = $this->database();
        $org = (int) ($_GET['org'] ?? 0);
        \requireManage($org, $database);
        \findOrg($org, $database);

        if ($request->method === 'POST') {
            (new ManageBookingsPostController($database))->handle($org);
        }

        (new ManageBookingsReadController($database))->render($org);
    }
}
