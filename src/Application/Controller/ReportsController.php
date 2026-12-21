<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;
use Queue\Infrastructure\Database;
use Queue\Repository\AppointmentReportsRepository;
use Queue\Repository\ManualReceiptReportsRepository;
use Queue\Repository\PaymentHistoryRepository;
use Queue\Repository\PaymentReportsRepository;
use Queue\Repository\SmsReportsRepository;
use Queue\Service\ReportCsvExportService;

// M14 report queries share one request-scoped Database composed by ControllerFactory.
final class ReportsController implements Controller
{
    public function __construct(private readonly \Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        $org = (int) ($_GET['org'] ?? 0);
        $from = (string) ($_GET['from'] ?? date('Y-m-d', strtotime('-30 days')));
        $to = (string) ($_GET['to'] ?? date('Y-m-d', strtotime('+30 days')));

        // Validate inputs and authorize the requested tenant before composing the
        // report Database. Repository scope checks remain in place as defense in depth.
        new \Queue\Domain\ReportPeriod($from, $to);
        if ($org === 0) {
            \superadmin();
        } else {
            \requireManage($org);
            \findOrg($org);
        }

        $database = ($this->databaseFactory)();
        if (!$database instanceof Database) {
            throw new \LogicException('Reports database factory must return Database');
        }

        $appointmentReports = new AppointmentReportsRepository($database);
        $appointmentReports->scope($org);

        if (($_GET['format'] ?? '') === 'payments-csv') {
            \rateLimit('report-export', 20, 600);
            (new ReportCsvExportService())->payments(
                (new PaymentReportsRepository($database))->exportRows($org, $from, $to)
            );
        }
        if (($_GET['format'] ?? '') === 'sms-csv') {
            \\rateLimit('report-export', 20, 600);
            (new ReportCsvExportService())->sms(
                (new SmsReportsRepository($database))->exportRows($org, $from, $to)
            );
        }
        if (($_GET['format'] ?? '') === 'manual-receipts-csv') {
            \rateLimit('report-export', 20, 600);
            $manualReports = new ManualReceiptReportsRepository($database, $appointmentReports);
            (new ReportCsvExportService())->manualReceipts($manualReports->rows($org, $from, $to));
        }

        $r = $appointmentReports->data($org, $from, $to);
        if (($_GET['format'] ?? '') === 'csv') {
            \rateLimit('report-export', 20, 600);
            (new ReportCsvExportService())->appointments($appointmentReports->rows($r));
        }

        $smsReport = (new SmsReportsRepository($database))->forPeriod($org, $from, $to);
        $paymentReport = (new PaymentReportsRepository($database))->summary($org, $from, $to);
        $paymentHistory = (new PaymentHistoryRepository($database))->forManager($org, $from, $to);
        $manualReceiptReport = (new ManualReceiptReportsRepository($database, $appointmentReports))->summary($org, $from, $to);
        $managerPaymentView = true;
        require dirname(__DIR__, 2) . '/views/reports.php';
    }
}
