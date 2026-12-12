<?php
declare(strict_types=1);
namespace Queue\Domain;

final class IntegrationPolicy
{
    public static function owner(int $org,?int $parent,string $policy,string $provider): ?int
    {
        if ($parent===null) return $provider==='inherit'?null:$org;
        return match($policy){
            'central'=>$parent,
            'independent'=>$provider==='inherit'?null:$org,
            'mixed'=>$provider==='inherit'?$parent:$org,
            default=>throw new \InvalidArgumentException('Invalid integration policy'),
        };
    }
}
