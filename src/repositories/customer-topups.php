<?php
declare(strict_types=1);

/** Read-only presentation context; all writes remain in PaymentTopUpService. */
function attachCustomerTopUpBalances(array &$rows): void
{
    if(config('PAYMENT_ENABLED','0')!=='1')return;
    $financial=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database(db()));
    $now=new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran'));
    foreach($rows as &$bookingRow){
        $bookingRow['topup_due']=0;
        if($bookingRow['status']!=='confirmed'||(int)$bookingRow['fee_irr']<1)continue;
        $start=new \DateTimeImmutable(
            $bookingRow['slot_date'].' '.$bookingRow['start_time'],
            new \DateTimeZone('Asia/Tehran')
        );
        if($start>$now){
            $balance=$financial->balance((int)$bookingRow['id'],(int)$bookingRow['fee_irr']);
            $bookingRow['topup_due']=(int)$balance['balance_irr'];
        }
    }
    unset($bookingRow);
}
