<?php
declare(strict_types=1);

namespace Queue\Domain;

final class PersianDate
{
    public static function format(string $date): string
    {
        if (!class_exists(\IntlDateFormatter::class)) {
            return $date.' (میلادی)';
        }
        $formatter = new \IntlDateFormatter('fa_IR@calendar=persian', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'Asia/Tehran', \IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd');
        $value = $formatter->format(new \DateTimeImmutable($date.' 12:00:00', new \DateTimeZone('Asia/Tehran')));
        return $value === false ? $date.' (میلادی)' : $value;
    }
}
