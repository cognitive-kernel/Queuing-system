<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Http\\Request;

final class ReceiptVerificationController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $module = 'receipt';
        $service = new \\Queue\\Service\\IssuedReceiptService(
            new \\Queue\\Infrastructure\\Database(\\db())
        );
        $verification = $service->verifyPublic(
            (string)($_GET['number'] ?? ''),
            (string)($_GET['signature'] ?? '')
        );
        $title = 'اعتبارسنجی رسید';
        require dirname(__DIR__, 2).'/views/receipt-verification.php';
    }
}
