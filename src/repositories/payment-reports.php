<?php
declare(strict_types=1);

function paymentReportData(int $org,string $from,string $to): array
{
    [$scope,$params]=reportScope($org);
    return query("SELECT o.id,o.name,COUNT(*) intents,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN 1 ELSE 0 END) paid_count,SUM(CASE WHEN p.status IN ('review','requesting','verifying') THEN 1 ELSE 0 END) review_count,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN p.total_irr ELSE 0 END) nominal,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN p.payable_irr ELSE 0 END) collected,SUM(CASE WHEN (p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL) THEN COALESCE(r.refunded,0) ELSE 0 END) refunded FROM booking_payment_intents p JOIN slots s ON s.id=p.slot_id JOIN organizations o ON o.id=p.organization_id LEFT JOIN (SELECT payment_id,SUM(amount_irr) refunded FROM booking_payment_refunds GROUP BY payment_id) r ON r.payment_id=p.id WHERE s.slot_date BETWEEN ? AND ?".$scope." GROUP BY o.id,o.name ORDER BY o.name",array_merge([$from,$to],$params))->fetchAll();
}
