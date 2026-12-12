<?php
declare(strict_types=1);

namespace Queue\Controller;

final class HomeController implements Controller
{
    public function render(\Queue\Http\Request $request, string &$title): void
    {
        $method = $request->method;
        $page = $request->route;
        $module = 'home';
        require dirname(__DIR__, 2) . '/pages/home.php';
    }
}
