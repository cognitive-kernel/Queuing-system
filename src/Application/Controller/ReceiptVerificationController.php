<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;

final class ReceiptVerificationController implements Controller
{
    public function __construct(private readonly Database $database) {}

    public function render(Request $request, string &$title): void
    {
        $module = 'receipt';
        $service = new \Queue\Service\IssuedReceiptService(
            $this->database
        );
        $verification = $service->verifyPublic(
            (string)($_GET['number'] ?? ''),
            (string)($_GET['signature'] ?? '')
        );
        $title = 'اعتبارسنجی رسید';
        require dirname(__DIR__, 2).'/views/receipt-verification.php';
    }
}
