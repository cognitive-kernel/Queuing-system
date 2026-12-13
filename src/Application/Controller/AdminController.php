<?php
declare(strict_types=1);

namespace Queue\Controller;

final class AdminController implements Controller
{
    public function render(\Queue\Http\Request $request, string &$title): void
    {
        $method = $request->method;
        $page = $request->route;
        $module = 'admin';
        require dirname(__DIR__, 2) . '/pages/admin.php';
    }
}
