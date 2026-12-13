<?php
declare(strict_types=1);

function bookingPricePolicy(int $org): array
{
    $row=query("SELECT COALESCE(i.booking_mode,'inherit') mode,COALESCE(i.deposit_percent,30) percent,COALESCE(p.booking_mode,'inherit') parent_mode,COALESCE(p.deposit_percent,30) parent_percent FROM organizations o LEFT JOIN organization_integrations i ON i.organization_id=o.id LEFT JOIN organization_integrations p ON p.organization_id=o.parent_id WHERE o.id=?",[$org])->fetch();
    if(!$row)throw new RuntimeException('Organization not found');
    if($row['mode']==='inherit'){
        $row['mode']=$row['parent_mode']==='inherit'?'free':$row['parent_mode'];
        $row['percent']=$row['parent_percent'];
    }
    return ['mode'=>$row['mode'],'percent'=>(int)$row['percent']];
}
