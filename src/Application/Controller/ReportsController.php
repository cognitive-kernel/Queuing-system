<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class ReportsController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        \reportPage((int) ($_GET['org'] ?? 0));
    }
}
