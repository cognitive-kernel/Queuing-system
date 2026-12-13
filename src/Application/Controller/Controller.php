<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

interface Controller
{
    public function render(Request $request, string &$title): void;
}
