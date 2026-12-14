<?php
declare(strict_types=1);

function customerPaymentHistory(int $customer): array
{
    return query("SELECT o.name,p.status,p.total_irr,p.payable_irr,p.provider_reference,p.paid_at,b.reference_code,b.status AS booking_status,s.slot_date,COALESCE((SELECT SUM(r.amount_irr) FROM booking_payment_refunds r WHERE r.payment_id=p.id),0) refunded FROM booking_payment_intents p JOIN organizations o ON o.id=p.organization_id JOIN slots s ON s.id=p.slot_id LEFT JOIN bookings b ON b.id=p.booking_id WHERE p.customer_id=? ORDER BY p.id DESC LIMIT 100",[$customer])->fetchAll();
}

function managerPaymentHistory(int $org,string $from,string $to): array
{
    [$scope,$params]=reportScope($org);
    $period=new \Queue\Domain\ReportPeriod($from,$to);
    return query("SELECT p.id,o.name,p.status,p.total_irr,p.payable_irr,p.provider_reference,p.paid_at,p.state_changed_at,s.slot_date,b.reference_code,b.status AS booking_status,COALESCE((SELECT SUM(r.amount_irr) FROM booking_payment_refunds r WHERE r.payment_id=p.id),0) refunded FROM booking_payment_intents p JOIN organizations o ON o.id=p.organization_id JOIN slots s ON s.id=p.slot_id LEFT JOIN bookings b ON b.id=p.booking_id WHERE s.slot_date BETWEEN ? AND ?".$scope." ORDER BY CASE WHEN p.status IN ('review','requesting','verifying') THEN 0 ELSE 1 END,p.id DESC LIMIT 200",array_merge([$period->from,$period->to],$params))->fetchAll();
}

function paymentStatusLabel(string $status): string
{
    return match($status){
        'refunded'=>'استرداد کامل','paid'=>'پرداخت تأییدشده','held'=>'رزرو موقت','requesting'=>'درخواست درگاه','awaiting'=>'انتظار پرداخت','verifying'=>'در حال تأیید','review'=>'نیازمند بررسی','expired'=>'منقضی','failed'=>'ناموفق',default=>'نامشخص'
    };
}
