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
        $title='رسید '.$receipt['receipt_number'];
        require dirname(__DIR__,2).'/views/receipt.php';
    }
}
