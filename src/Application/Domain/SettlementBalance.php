<?php
declare(strict_types=1);
namespace Queue\Domain;

final class SettlementBalance
{
    public static function calculate(int $fee,int $discount,int $online,int $manual,int $refund): array
    {
        if(min($fee,$discount,$online,$manual,$refund)<0 || $discount>$fee || $refund>$online || $manual>PHP_INT_MAX-$online) {
            throw new \InvalidArgumentException('Invalid settlement amounts');
        }
        $net=$fee-$discount;
        $received=$online-$refund+$manual;
        return ['fee_irr'=>$fee,'discount_irr'=>$discount,'net_fee_irr'=>$net,'received_irr'=>$received,'refunded_irr'=>$refund,
            'balance_irr'=>max(0,$net-$received),'overpayment_irr'=>max(0,$received-$net)];
    }
}
