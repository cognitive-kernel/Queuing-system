<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function absenceAssert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$pdo=db();
$pdo->beginTransaction();
try {
    $suffix=bin2hex(random_bytes(6));
    $date=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Absence test','absence-test-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$suffix,'Test','Customer',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',[$org,$date,'09:00','09:30']);
    $slot=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',[$slot,$user,strtoupper(bin2hex(random_bytes(8)))]);
    $booking=(int)$pdo->lastInsertId();
    query('INSERT INTO organization_reminders(organization_id,minutes_before) VALUES(?,60)',[$org]);
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider A']);
    $person=(int)$pdo->lastInsertId();
    query('INSERT INTO booking_provider_assignments(booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by) VALUES(?,?,?,?,?,?,?,?)',[$booking,$person,'Provider A','','','Absence test','Absence test',$user]);
    $repository=new Queue\Repository\BookingRepository(new Queue\Infrastructure\Database($pdo));
    absenceAssert(!$repository->hasProviderAbsence($booking),'no absence initially');
    $repository->scheduleReminder($booking);
    absenceAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'initial reminder scheduled');
    query('INSERT INTO provider_absences(provider_id,absence_date,start_time,end_time) VALUES(?,?,?,?)',[$person,$date,'09:10','09:20']);
    absenceAssert($repository->hasProviderAbsence($booking),'overlapping provider absence detected');
    $repository->scheduleReminder($booking);
    absenceAssert(!query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'conflicted reminder removed');
    query('DELETE FROM provider_absences WHERE provider_id=?',[$person]);
    $repository->scheduleReminder($booking);
    absenceAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'reminder restored when absence ends');
    echo "Provider absence reminder checks passed\n";
} finally {
    $pdo->rollBack();
}
