<?php
declare(strict_types=1);
function retrySubscriptionPayment(int $id): bool {
    superadmin();
    $row=query("SELECT token,authority FROM subscription_payments WHERE id=? AND status IN ('awaiting','review') AND authority IS NOT NULL",[$id])->fetch();
    if(!$row)abort(409,'تراکنش قابل بررسی نیست.');
    return (new \Queue\Service\SubscriptionService(new \Queue\Infrastructure\Database(db()),new \Queue\Payment\ZarinpalGateway()))->confirm($row['token'],$row['authority']);
}
function exportSubscriptionPayments(): never {
    superadmin();
    $rows=query("SELECT p.id,o.name,p.months,p.amount_irr,p.status,p.created_at,p.paid_at,p.provider_reference,p.previous_until,p.extended_until FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id ORDER BY p.id DESC");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="subscription-payments.csv"');
    header('Cache-Control: no-store');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['شناسه','شرکت','ماه','ریال','وضعیت','ثبت UTC','پرداخت UTC','مرجع بانکی','پایان قبلی','پایان جدید'],',','"','');
    while($row=$rows->fetch(PDO::FETCH_NUM)){
        $row=array_map(static function($v): string {
            $s=(string)$v;
            return preg_match('/^[\s\x00-\x1f]*[=+\-@]|^[\t\r\n]/u',$s)?"'".$s:$s;
        },$row);
        fputcsv($out,$row,',','"','');
    }
    fclose($out);exit;
}
