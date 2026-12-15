<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class HomeController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $title = 'مجموعه‌ها';
        require_once dirname(__DIR__, 2) . '/repositories/directory.php';
        $organizations = \publicOrganizations();
        require dirname(__DIR__, 2) . '/views/home.php';
    }
}
