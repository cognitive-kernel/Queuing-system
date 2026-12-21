<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/autoload.php';

use Queue\Service\ReportCsvExportService;

function checkCsvOwned(bool $condition,string $message): void
{
    if(!$condition)throw new RuntimeException('M14 CSV export: '.$message);
}
$cases=[
    ['=1+2',"'=1+2"],['+SUM(A1)',"'+SUM(A1)"],['-4', "'-4"],
    ['@SUM(A1)',"'@SUM(A1)"],["\t=cmd","'\t=cmd"],
    ["\r\n+HYPERLINK(A1)","'\r\n+HYPERLINK(A1)"],
    [' text',' text'],['normal@example.org','normal@example.org'],
    ['12345','12345'],['', ''],[null,''],[100, '100'],
];
foreach($cases as [$value,$expected]){
    checkCsvOwned(ReportCsvExportService::safeCell($value)===$expected,
        'formula protection or normal content altered');
}
$output=fopen('php://temp','w+');
$records=[
    ['one','=1+1','سه'],
    ['two',"\t@danger","line\nwith comma, and \"quote\""],
];
ReportCsvExportService::writeCsv($output,['شناسه','مقدار','توضیحات'],$records);
rewind($output);
$csv=stream_get_contents($output);fclose($output);
checkCsvOwned(str_starts_with($csv,"\xEF\xBB\xBF"),'BOM is required for spreadsheet display');
$stream=fopen('php://temp','w+');
fwrite($stream,substr($csv,3));rewind($stream);
$header=fgetcsv($stream,0,',','"','');
$row1=fgetcsv($stream,0,',','"','');
$row2=fgetcsv($stream,0,',','"','');
checkCsvOwned($header===['شناسه','مقدار','توضیحات'],'Farsi header kept');
checkCsvOwned($row1===['one',"'=1+1",'سه'],'spreadsheet formula escaped in a real CSV');
checkCsvOwned($row2===['two',"'\t@danger","line\nwith comma, and \"quote\""],
    'CSV multiline and quoting preserved');
checkCsvOwned(fgetcsv($stream,0,',','"','')===false,'output complete without artificial paging');
fclose($stream);
$owned=file_get_contents(dirname(__DIR__).'/src/Application/Service/ReportCsvExportService.php');
checkCsvOwned(str_contains($owned,'while($row=$rows->fetch(PDO::FETCH_NUM))'),
    'stream report rows until exhausted, not a loaded UI page');
checkCsvOwned(str_contains($owned,'Cache-Control: no-store'),'CSV must avoid client-side cache');
checkCsvOwned(str_contains($owned,'function sms(PDOStatement $rows)'),'SMS report has a streaming CSV response');
checkCsvOwned(str_contains($owned,"'sms-report.csv'"),'SMS export has a stable download filename');
checkCsvOwned(str_contains($owned,"'وضعیت ارسال'"),'SMS export labels delivery status');
checkCsvOwned(str_contains($owned,"'زمان پذیرش سرویس UTC'"),'SMS export distinguishes provider acceptance from handset delivery');
$smsRepository=file_get_contents(dirname(__DIR__).'/src/Application/Repository/SmsReportsRepository.php');
checkCsvOwned(str_contains($smsRepository,'function exportRows('),'SMS export query exists');
checkCsvOwned(str_contains($smsRepository,'->scope($org)'),'SMS export uses the canonical tenant scope');
checkCsvOwned(str_contains($smsRepository,'n.event_type,n.status,n.attempts'),'SMS export includes event and delivery state');
checkCsvOwned(!str_contains($smsRepository,'n.mobile')&&!str_contains($smsRepository,'n.message'),'SMS export does not disclose phone numbers or message contents');
$reportsController=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ReportsController.php');
checkCsvOwned(str_contains($reportsController,"'sms-csv'"),'controller exposes an explicit SMS download route');
$smsView=file_get_contents(dirname(__DIR__).'/src/views/partials/sms-report.php');
checkCsvOwned(str_contains($smsView,"format'=>'sms-csv'"),'SMS report links to its full CSV export');
echo "M14 CSV formula guard, unicode, multi-line, streaming contracts passed\n";
