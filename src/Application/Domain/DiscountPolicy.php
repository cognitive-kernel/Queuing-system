<?php
declare(strict_types=1);
namespace Queue\Domain;

final class DiscountPolicy
{
    public static function percentage(int $fee,int $percent): int
    {
        if($fee<0 || $percent<0 || $percent>100) throw new \InvalidArgumentException('Invalid discount');
        return intdiv($fee,100)*$percent+intdiv(($fee%100)*$percent,100);
    }
}
