<?php
declare(strict_types=1);

namespace Queue\Service;

use DateTimeImmutable;
use DateTimeZone;
use Queue\Infrastructure\Database;

/** M08: customer dashboard presentation; payment writes remain elsewhere. */
final class CustomerTopUpPresentationService
{
    public function __construct(private readonly Database $database)
    {
    }

    public function attach(array &$rows): void
    {
        if (\config('PAYMENT_ENABLED','0')!=='1')return;
        $financial=new ReceptionService($this->database);
        $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
        foreach($rows as &$bookingRow){
            $bookingRow['topup_due']=0;
            if($bookingRow['status']!=='confirmed'||(int)$bookingRow['fee_irr']<1)continue;
            $start=new DateTimeImmutable($bookingRow['slot_date'].' '.$bookingRow['start_time'],new DateTimeZone('Asia/Tehran'));
            if($start>$now){
                $balance=$financial->balance((int)$bookingRow['id'],(int)$bookingRow['fee_irr']);
                $bookingRow['topup_due']=(int)$balance['balance_irr'];
            }
        }
        unset($bookingRow);
    }
}
