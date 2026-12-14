<?php
declare(strict_types=1);

function paymentReportData(int $org,string $from,string $to): array
{
    [$scope,$params]=reportScope($org);
    $period=new \Queue\Domain\ReportPeriod($from,$to);
    return query("SELECT o.id,o.name,COUNT(*) intents,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN 1 ELSE 0 END) paid_count,SUM(CASE WHEN p.status IN ('review','requesting','verifying') THEN 1 ELSE 0 END) review_count,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN p.total_irr ELSE 0 END) nominal,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN p.payable_irr ELSE 0 END) collected,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN COALESCE(r.refunded,0) ELSE 0 END) refunded FROM booking_payment_intents p JOIN slots s ON s.id=p.slot_id JOIN organizations o ON o.id=p.organization_id LEFT JOIN (SELECT payment_id,SUM(amount_irr) refunded FROM booking_payment_refunds GROUP BY payment_id) r ON r.payment_id=p.id WHERE s.slot_date BETWEEN ? AND ?".$scope." GROUP BY o.id,o.name ORDER BY o.name",array_merge([$period->from,$period->to],$params))->fetchAll();
}

function paymentExportRows(int $org,string $from,string $to): PDOStatement
{
    [$scope,$params]=reportScope($org);
    $period=new \Queue\Domain\ReportPeriod($from,$to);
    return query("SELECT p.id,o.name,s.slot_date,p.status,p.total_irr,p.payable_irr,CASE WHEN p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL THEN p.payable_irr ELSE 0 END AS collected,COALESCE(r.refunded,0) AS refunded,CASE WHEN p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL THEN p.payable_irr-COALESCE(r.refunded,0) ELSE 0 END AS net_collected,p.provider_reference,p.paid_at,b.reference_code,b.status AS booking_status FROM booking_payment_intents p JOIN slots s ON s.id=p.slot_id JOIN organizations o ON o.id=p.organization_id LEFT JOIN bookings b ON b.id=p.booking_id LEFT JOIN (SELECT payment_id,SUM(amount_irr) refunded FROM booking_payment_refunds GROUP BY payment_id) r ON r.payment_id=p.id WHERE s.slot_date BETWEEN ? AND ?".$scope." ORDER BY s.slot_date,p.id",array_merge([$period->from,$period->to],$params));
}
