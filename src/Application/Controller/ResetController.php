<?php
declare(strict_types=1);

namespace Queue\Controller;

final class ResetController implements Controller
{
    public function render(\Queue\Http\Request $request, string &$title): void
    {
        $method = $request->method;
        $page = $request->route;
        $module = 'reset';
        require dirname(__DIR__, 2) . '/pages/reset.php';
    }
}
