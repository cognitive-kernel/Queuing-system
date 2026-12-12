<?php
declare(strict_types=1);
namespace Queue\Controller;

final class QueueDisplayController implements Controller
{
    public function render(\Queue\Http\Request $request,string &$title): void
    {
        header('Referrer-Policy: no-referrer');
        require dirname(__DIR__,2).'/views/queue-display.php';
        exit;
    }
}
