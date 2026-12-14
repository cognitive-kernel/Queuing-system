<?php
declare(strict_types=1);

namespace Queue\Domain;

use DateTimeImmutable;
use Queue\Validation\Appointment;

final class ReportPeriod
{
    public function __construct(public readonly string $from, public readonly string $to)
    {
        if (!Appointment::date($from) || !Appointment::date($to) || $from > $to) {
            \abort(422, 'بازه تاریخ نامعتبر است؛ حداکثر ۳۶۶ روز.');
        }

        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        if ($start->diff($end)->days > 366) {
            \abort(422, 'بازه تاریخ نامعتبر است؛ حداکثر ۳۶۶ روز.');
        }
    }
}
