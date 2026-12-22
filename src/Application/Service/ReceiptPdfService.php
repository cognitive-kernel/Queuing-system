<?php
declare(strict_types=1);

namespace Queue\Service;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;
use InvalidArgumentException;

/** Render an immutable issued-receipt snapshot as a downloadable Persian PDF. */
final class ReceiptPdfService
{
    public function render(array $receipt, string $verificationUrl, string $paper = 'a4'): string
    {
        $formats = [
            '58' => [[58, 200], 3],
            '80' => [[80, 240], 4],
            'a4' => ['A4', 10],
            'a5' => ['A5', 8],
        ];
        if (!isset($formats[$paper])) {
            throw new InvalidArgumentException('قطع کاغذ رسید نامعتبر است.');
        }
        if (!class_exists(Mpdf::class)) {
            throw new RuntimeException('کتابخانه تولید PDF نصب نشده است.');
        }

        $snapshot = $receipt['snapshot'] ?? null;
        if (!is_array($snapshot) || !is_array($snapshot['amounts'] ?? null)) {
            throw new InvalidArgumentException('تصویر ثابت رسید معتبر نیست.');
        }
        $amounts = $snapshot['amounts'];
        $labels = ($receipt['receipt_type'] ?? '') === 'refund' ? [
            'fee_irr' => 'هزینه خدمت',
            'refund_total_irr' => 'مجموع استرداد تأییدشده',
            'refund_count' => 'تعداد تراکنش استرداد',
            'received_irr' => 'دریافتی خالص پس از استرداد',
        ] : [
            'fee_irr' => 'هزینه خدمت',
            'discount_irr' => 'تخفیف',
            'net_fee_irr' => 'خالص هزینه',
            'received_irr' => 'دریافتی خالص',
            'balance_irr' => 'مانده',
            'overpayment_irr' => 'اضافه دریافت',
        ];
        $type = ['booking' => 'رزرو', 'payment' => 'دریافت', 'settlement' => 'تسویه', 'refund' => 'استرداد تأییدشده'][$receipt['receipt_type'] ?? ''] ?? 'رسید';
        $rows = '';
        foreach ($labels as $key => $label) {
            $value=number_format((int)($amounts[$key] ?? ($snapshot[$key] ?? 0)));
            $unit=$key==='refund_count' ? ' مورد' : ' ریال';
            $rows .= '<tr><th>'.$this->escape($label).'</th><td>'.$value.$unit.'</td></tr>';
        }
        $refundDetails='';
        if (($receipt['receipt_type'] ?? '') === 'refund') {
            $refundDetails='<h2>جزئیات استردادهای ثبت‌شده</h2><table><thead><tr><th>شناسه پرداخت</th><th>مرجع پرداخت</th><th>مبلغ</th><th>مرجع استرداد</th><th>علت</th><th>زمان ثبت</th></tr></thead><tbody>';
            foreach (($snapshot['refunds'] ?? []) as $refund) {
                if (!is_array($refund)) continue;
                $refundDetails.='<tr><td>'.$this->escape((string)($refund['payment_id']??'')).'</td>'
                    .'<td>'.$this->escape((string)($refund['payment_reference']??'')).'</td>'
                    .'<td>'.number_format((int)($refund['amount_irr']??0)).' ریال</td>'
                    .'<td>'.$this->escape((string)($refund['external_reference']??'')).'</td>'
                    .'<td>'.$this->escape((string)($refund['reason']??'')).'</td>'
                    .'<td>'.$this->escape((string)($refund['recorded_at']??'')).'</td></tr>';
            }
            $refundDetails.='</tbody></table>';
        }
        [$format, $margin] = $formats[$paper];
        $temporaryDirectory = sys_get_temp_dir().'/queue-receipt-pdf';
        if (!is_dir($temporaryDirectory) && !mkdir($temporaryDirectory, 0700, true) && !is_dir($temporaryDirectory)) {
            throw new RuntimeException('مسیر موقت تولید PDF قابل ایجاد نیست.');
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'default_font' => 'dejavusans',
            'tempDir' => $temporaryDirectory,
            'margin_left' => $margin,
            'margin_right' => $margin,
            'margin_top' => $margin,
            'margin_bottom' => $margin,
        ]);
        $number = (string)($receipt['receipt_number'] ?? '');
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('رسید '.$number);
        $mpdf->SetAuthor('نوبتینو');
        $mpdf->WriteHTML('<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><style>
            body{font-family:dejavusans,sans-serif;font-size:10pt;direction:rtl;color:#17212b}
            h1{font-size:16pt;text-align:center;margin:0 0 14px}
            .meta p{margin:5px 0;line-height:1.7}
            table{width:100%;border-collapse:collapse;margin-top:12px}
            th,td{border:1px solid #aab4bf;padding:7px;text-align:right}
            th{width:48%;background:#f1f4f7}
            .note{font-size:8pt;line-height:1.8;margin-top:14px}
            .verify{text-align:center;margin-top:12px;font-size:8pt;word-wrap:break-word}
        </style></head><body>
        <h1>رسید '.$this->escape($number).'</h1>
        <div class="meta">
          <p>نوع رسید: '.$this->escape($type).'</p>
          <p>زمان صدور (UTC): '.$this->escape((string)($snapshot['issued_at_utc'] ?? '')).'</p>
          <p>مجموعه: '.$this->escape((string)($snapshot['company'] ?? '')).' / '.$this->escape((string)($snapshot['unit'] ?? '')).'</p>
          <p>مشتری: '.$this->escape((string)($snapshot['customer'] ?? '')).'</p>
          <p>ارائه‌دهنده: '.$this->escape((string)($snapshot['provider'] ?? 'تخصیص نیافته')).'</p>
          <p>کد نوبت: '.$this->escape((string)($snapshot['booking_reference'] ?? '')).'</p>
          <p>تاریخ نوبت: '.$this->escape((string)($snapshot['appointment_date'] ?? '')).' — '.$this->escape((string)($snapshot['appointment_start'] ?? '')).'</p>
        </div>
        <table><tbody>'.$rows.'</tbody></table>'.$refundDetails.'
        <p class="note">این سند بر اساس تصویر ثابت رسید در زمان صدور تولید شده است. دریافت دستی یا تطبیق فایل، تأیید مستقل بانک نیست.</p>
        <div class="verify">اعتبارسنجی اصالت رسید<br>'.$this->escape($verificationUrl).'<br>
          <barcode code="'.$this->escape($verificationUrl).'" type="QR" size="1.0" error="M" />
        </div>
        </body></html>');
        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
