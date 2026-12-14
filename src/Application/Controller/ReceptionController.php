<?php
declare(strict_types=1);

namespace Queue\Controller;

final class ReceptionController implements Controller
{
    public function render(\Queue\Http\Request $request, string &$title): void
    {
        $module='reception';
        $title='پذیرش و دریافت';
        require dirname(__DIR__,2).'/pages/reception.php';
    }
}
