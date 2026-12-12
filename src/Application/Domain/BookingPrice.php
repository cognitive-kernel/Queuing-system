<?php
declare(strict_types=1);
namespace Queue\Domain;

final class BookingPrice
{
    public static function calculate(int $fee,string $mode,int $percent): array
    {
        if($fee<0 || !in_array($mode,['free','deposit','full'],true) || $percent<1 || $percent>100) {
            throw new \InvalidArgumentException('Invalid booking price policy');
        }
        if($mode==='free')return ['total_irr'=>$fee,'deposit_percent'=>0,'payable_irr'=>0,'balance_irr'=>$fee];
        if($fee===0)throw new \DomainException('Paid booking requires a positive fee');
        $percent=$mode==='full'?100:$percent;
        $payable=intdiv($fee,100)*$percent+intdiv(($fee%100)*$percent+99,100);
        return ['total_irr'=>$fee,'deposit_percent'=>$percent,'payable_irr'=>$payable,'balance_irr'=>$fee-$payable];
    }
}
