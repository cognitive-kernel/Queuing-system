<?php
declare(strict_types=1);

namespace Queue\Service;

use PDO;
use PDOStatement;

/**
 * M14: stream complete, previously-authorized reports to CSV.
 * CSV is an explicit download exception to AJAX-only in-page operations.
 */
final class ReportCsvExportService
{
    /** Neutralize spreadsheet formulas, including whitespace/control character prefixes. */
    public static function safeCell(mixed $value): string
    {
        $text=(string)($value??'');
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u',$text)?"'".$text:$text;
    }

    /**
     * @param iterable<array<int|string,mixed>> $rows
     * @param list<string> $headings
     */
    public static function writeCsv($out,array $headings,iterable $rows): void
    {
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,$headings,',','"','');
        foreach($rows as $row){
            fputcsv($out,array_map(self::safeCell(...),array_values($row)),',','"','');
        }
    }

    /** @param list<string> $headings */
    private static function stream(string $name,array $headings,PDOStatement $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$name.'"');
        header('Cache-Control: no-store');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,$headings,',','"','');
        while($row=$rows->fetch(PDO::FETCH_NUM)){
            fputcsv($out,array_map(self::safeCell(...),$row),',','"','');
        }
        fclose($out);
        exit;
    }

    public function appointments(PDOStatement $rows): never
    {
        $headers=['مجموعه','تاریخ میلادی','ساعت','نام','نام خانوادگی','موبایل','کد رهگیری','وضعیت','مبلغ اسمی ریال'];
        self::stream('appointments.csv',$headers,$rows);
    }

    public function payments(PDOStatement $rows): never
    {
        self::stream('payments.csv',[
            'شناسه','مجموعه','تاریخ اولیه نوبت','وضعیت پرداخت','هزینه کل ریال',
            'مبلغ درخواست ریال','وصول ریال','استرداد ریال','خالص وصول ریال',
            'پیگیری بانکی','زمان تأیید UTC','کد نوبت','وضعیت نوبت'
        ],$rows);
    }

    public function sms(PDOStatement $rows): never
    {
        self::stream('sms-report.csv',[
            'مجموعه','تاریخ نوبت','کد نوبت','نوع رویداد','وضعیت ارسال',
            'تعداد تلاش','موعد تلاش بعدی UTC','زمان پذیرش سرویس UTC'
        ],$rows);
    }

    public function manualReceipts(PDOStatement $rows): never
    {
        self::stream('manual-receipts.csv',[
            'شناسه دریافت','واحد','تاریخ نوبت','کد نوبت','روش دریافت',
            'حساب/پایانه','مبلغ اولیه ریال','مبلغ اصلاحی ریال','مبلغ خالص ریال',
            'وضعیت بررسی داخلی','پذیرفته‌شده داخلی ریال','در انتظار بررسی ریال',
            'ردشده ریال','شناسه تراکنش','شناسه تکمیلی بانک','زمان واقعی دریافت UTC',
            'زمان ثبت UTC','شناسه سند بررسی','دلیل بررسی','زمان بررسی UTC',
            'ثبت‌کننده','بررسی‌کننده'
        ],$rows);
    }
}
