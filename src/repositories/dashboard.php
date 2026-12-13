<?php
declare(strict_types=1);

function systemDashboardMetrics(): array
{
    superadmin();
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    return [
        'organizations' => (int)query('SELECT COUNT(*) FROM organizations WHERE is_active=1')->fetchColumn(),
        'users' => (int)query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn(),
        'appointments' => (int)query("SELECT COUNT(*) FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.slot_date=? AND b.status='confirmed'", [$today])->fetchColumn(),
        'nominal' => (string)query("SELECT COALESCE(SUM(b.fee_irr),0) FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.slot_date=? AND b.status='confirmed'", [$today])->fetchColumn(),
    ];
}
