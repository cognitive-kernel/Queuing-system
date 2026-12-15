<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

/**
 * A customer's expired no-show must be recordable even if the assigned
 * provider has an emergency absence. Arrival and service still honor absence.
 * Exercises the real ReceptionService transaction and tenant guards.
 */
function noShowAssert(bool $condition,string $message): void
{
    if(!$condition)throw new RuntimeException($message);
}
$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$org=0;$actor=0;$provider=0;$booking=0;
try{
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['No show absence','no-show-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
        ['no-show-'.$suffix,'No','Show',password_hash($suffix,PASSWORD_DEFAULT)]);
    $actor=(int)$pdo->lastInsertId();
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$actor,$org]);
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$actor])->fetchColumn();
    $_SESSION=['user_id'=>$actor,'last_activity'=>time(),'session_version'=>0,
        'password_fingerprint'=>passwordFingerprint($hash)];
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Absent Provider']);
    $provider=(int)$pdo->lastInsertId();
    $date=(new DateTimeImmutable('-2 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',
        [$org,$date,'09:00','09:30']);
    $slot=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',
        [$slot,$actor,strtoupper(bin2hex(random_bytes(8)))]);
    $booking=(int)$pdo->lastInsertId();
    query('INSERT INTO booking_provider_assignments(booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by) VALUES(?,?,?,?,?,?,?,?)',
        [$booking,$provider,'Absent Provider','','','No show absence','No show absence',$actor]);
    query('INSERT INTO provider_absences(provider_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?)',
        [$provider,$date,'09:00','09:30','Emergency']);
    $service=new Queue\Service\ReceptionService(new Queue\Infrastructure\Database($pdo));
    $service->execute($org,$booking,'no_show',[]);
    noShowAssert(query('SELECT attendance FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn()==='no_show',
        'expired customer no-show recorded despite provider absence');
    noShowAssert((int)query("SELECT COUNT(*) FROM queue_tickets WHERE booking_id=?",[$booking])->fetchColumn()===0,
        'no-show never creates a queue ticket');
    noShowAssert(query('SELECT closed_at FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn()!==null,
        'no-show is closed and timestamped');
    $rejected=false;
    try{$service->execute($org,$booking,'arrive',[]);}catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    noShowAssert($rejected,'closed attendance cannot be changed into arrived');
    echo "Expired no-show is independent of provider absence and preserves queue history\n";
}finally{
    $_SESSION=$previousSession;
    if($booking){
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$booking]);
        query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$booking]);
        query('DELETE FROM bookings WHERE id=?',[$booking]);
    }
    if($org){
        query('DELETE FROM slots WHERE organization_id=?',[$org]);
        query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
    }
    if($provider){
        query('DELETE FROM provider_absences WHERE provider_id=?',[$provider]);
        query('DELETE FROM service_providers WHERE id=?',[$provider]);
    }
    if($org){
        query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
    if($actor)query('DELETE FROM users WHERE id=?',[$actor]);
}
