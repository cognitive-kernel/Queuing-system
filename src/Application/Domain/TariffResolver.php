<?php
declare(strict_types=1);
namespace Queue\Domain;

final class TariffResolver
{
    public static function resolve(array $rules,string $date,int $weekday,string $start,string $end,int $fallback): int
    {
        foreach($rules as $rule){
            if($date >= $rule['valid_from'] && $date <= $rule['valid_to']
                && ($rule['weekday']===null || (int)$rule['weekday']===$weekday)
                && substr($rule['start_time'],0,5)<=$start && substr($rule['end_time'],0,5)>=$end){
                return (int)$rule['fee_irr'];
            }
        }
        return $fallback;
    }
}
