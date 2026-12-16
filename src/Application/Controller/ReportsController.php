<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Http\Request;

// The report is built here, not delegated to an HTTP-facing legacy wrapper.
// Shared SQL query functions remain in the owned repositories until M15 DI review.
final class ReportsController implements Controller
{
    public function render(Request $request, string &$title): void
    {
        $org = (int) ($_GET['org'] ?? 0);
        $from = (string) ($_GET['from'] ?? date('Y-m-d', strtotime('-30 days')));
        $to = (string) ($_GET['to'] ?? date('Y-m-d', strtotime('+30 days')));

        $appointmentReports=\Queue\Repository\AppointmentReportsRepository::fromCurrentConnection();
        $appointmentReports->scope($org);
        // Keep identical date validation and authorization for HTML and CSV.
        new \Queue\Domain\ReportPeriod($from, $to);

        if (($_GET['format'] ?? '') === 'payments-csv') {
            \rateLimit('report-export', 20, 600);
            (new \Queue\Service\ReportCsvExportService())->payments(\Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->exportRows($org, $from, $to));
        }
        if (($_GET['format'] ?? '') === 'manual-receipts-csv') {
            \rateLimit('report-export', 20, 600);
            (new \Queue\Service\ReportCsvExportService())->manualReceipts(\Queue\Repository\ManualReceiptReportsRepository::fromCurrentConnection()->rows($org, $from, $to));
        }

        $r = $appointmentReports->data($org, $from, $to);
        if (($_GET['format'] ?? '') === 'csv') {
            \rateLimit('report-export', 20, 600);
            (new \Queue\Service\ReportCsvExportService())->appointments($r);
        }

        $smsReport = \Queue\Repository\SmsReportsRepository::fromCurrentConnection()->forPeriod($org, $from, $to);
        $paymentReport = \Queue\Repository\PaymentReportsRepository::fromCurrentConnection()->summary($org, $from, $to);
        $paymentHistory = \Queue\Repository\PaymentHistoryRepository::fromCurrentConnection()->forManager($org, $from, $to);
        $manualReceiptReport = \Queue\Repository\ManualReceiptReportsRepository::fromCurrentConnection()->summary($org, $from, $to);
        $managerPaymentView = true;
        require dirname(__DIR__, 2) . '/views/reports.php';
    }
}
