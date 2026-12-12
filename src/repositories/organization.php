<?php
declare(strict_types=1);
function weeklyRules(int $org): array {
    return query('SELECT * FROM weekly_hours WHERE organization_id=? ORDER BY weekday,start_time',[$org])->fetchAll();
}

function dateOverrides(int $org): array {
    return query('SELECT * FROM date_overrides WHERE organization_id=? AND work_date>=CURRENT_DATE ORDER BY work_date LIMIT 50',[$org])->fetchAll();
}

function recentBookings(int $org): array {
    return query('SELECT b.*,s.slot_date,s.start_time,u.first_name,u.last_name,u.phone FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN users u ON u.id=b.customer_id WHERE s.organization_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$org])->fetchAll();
}

function adminOrganizations(): array {
 return query('SELECT o.*,p.name parent_name FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id ORDER BY o.parent_id,o.name')->fetchAll();
}

function updateOrganizationIdentity(int $org,string $name,string $description): void {
 query('UPDATE organizations SET name=?,description=? WHERE id=?',[$name,$description,$org]);
}
