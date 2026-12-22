<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Infrastructure\Database;

final class ReceiptController implements Controller
{
    public function __construct(private readonly Database $database) {}

    public function render(\Queue\Http\Request $request, string &$title): void
    {
        $module='receipt';
        $org=(int)($_GET['org']??0);
        \requireManage($org);
        $service=new \Queue\Service\IssuedReceiptService($this->database);
        $receipt=$service->readForManager($org,(string)($_GET['number']??''));
        $verificationUrl=\route('receipt-verify',[
            'number'=>$receipt['receipt_number'],
            'signature'=>$service->verificationSignature($receipt['receipt_number']),
        ]);
        if (($_GET['format'] ?? '') === 'pdf') {
            $paper=(string)($_GET['paper']??'a4');
            $pdf=(new \\Queue\\Service\\ReceiptPdfService())->render($receipt,$verificationUrl,$paper);
            while (ob_get_level()>0) ob_end_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="receipt-'.$receipt['receipt_number'].'.pdf"');
            header('Content-Length: '.strlen($pdf));
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            echo $pdf;
            exit;
        }
        $title='رسید '.$receipt['receipt_number'];
        require dirname(__DIR__,2).'/views/receipt.php';
    }
}
