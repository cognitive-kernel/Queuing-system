<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

final class LogoutController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        if ($request->method !== 'POST') {
            \abort(405, 'روش غیرمجاز');
        }
        $_SESSION = [];
        session_regenerate_id(true);
        \redirect(\route('home'));
    }
}
