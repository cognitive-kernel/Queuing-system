<?php
declare(strict_types=1);
function csvSafe(string $value): string {
 return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u',$value)?"'".$value:$value;
}
function exportReport(array $r): never {
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="appointments.csv"');header('Cache-Control: no-store');
  $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
  fputcsv($out,['مجموعه','تاریخ میلادی','ساعت','نام','نام خانوادگی','موبایل','کد رهگیری','وضعیت','مبلغ اسمی ریال'],',','"','');
  $st=reportRows($r);
  while($row=$st->fetch())fputcsv($out,array_map(fn($v)=>csvSafe((string)$v),array_values($row)),',','"','');
  fclose($out);exit;
}

function exportPayments(PDOStatement $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payments.csv"');
    header('Cache-Control: no-store');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['شناسه','مجموعه','تاریخ اولیه نوبت','وضعیت پرداخت','هزینه کل ریال','مبلغ درخواست ریال','وصول ریال','استرداد ریال','خالص وصول ریال','پیگیری بانکی','زمان تأیید UTC','کد نوبت','وضعیت نوبت'],',','"','');
    while($row=$rows->fetch(PDO::FETCH_NUM)){
        fputcsv($out,array_map(static fn($value)=>csvSafe((string)$value),$row),',','"','');
    }
    fclose($out);
    exit;
}
