<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/autoload.php';

function positionCheck(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException($label);
}
$pdo=db();
$suffix=bin2hex(random_bytes(6));
$pdo->beginTransaction();
try {
    $orgs=[];$providers=[];$users=[];
    foreach(['first','second'] as $label) {
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Queue '.$label,'queue-position-'.$label.'-'.$suffix]);
        $orgs[$label]=(int)$pdo->lastInsertId();
        query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$orgs[$label],'Provider '.$label]);
        $providers[$label]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$orgs['first'],'Another provider']);
    $providers['other']=(int)$pdo->lastInsertId();
    foreach(['customer','stranger'] as $label) {
        query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
           ['position-'.$label.'-'.$suffix,'0915'.substr(bin2hex(random_bytes(6)),0,7),'Queue',$label,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$label]=(int)$pdo->lastInsertId();
    }
    $slots=[];
    foreach(['first','second'] as $label) {
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,30,0,0)',
          [$orgs[$label],'2027-01-03','09:00:00','09:30:00']);
        $slots[$label]=(int)$pdo->lastInsertId();
    }
    $insert=function(string $org,string $owner,?int $provider,string $queued,string $status='waiting') use ($pdo,$orgs,$slots,$users): int {
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',
          [$slots[$org],$users[$owner],strtoupper(bin2hex(random_bytes(8)))]);
        $booking=(int)$pdo->lastInsertId();
        query('INSERT INTO queue_tickets(booking_id,organization_id,provider_id,public_number,queued_at,status) VALUES(?,?,?,?,?,?)',
          [$booking,$orgs[$org],$provider,strtoupper(bin2hex(random_bytes(6))),$queued,$status]);
        return $booking;
    };
    $base='2026-12-15 07:30:00';
    $older=$insert('first','stranger',$providers['first'],$base);
    $equalBefore=$insert('first','stranger',$providers['first'],'2026-12-15 07:31:00');
    $mine=$insert('first','customer',$providers['first'],'2026-12-15 07:31:00');
    $equalAfter=$insert('first','stranger',$providers['first'],'2026-12-15 07:31:00');
    $otherProvider=$insert('first','stranger',$providers['other'],$base);
    $otherOrg=$insert('second','stranger',$providers['second'],$base);
    $unassigned=$insert('first','stranger',null,$base);
    $ownNull=$insert('first','customer',null,'2026-12-15 07:31:00');
    $finished=$insert('first','stranger',$providers['first'],'2026-12-14 08:00:00','finished');
    query('UPDATE queue_tickets SET started_at=?,finished_at=? WHERE booking_id=?',
        ['2026-12-14 08:00:00','2026-12-14 08:30:00',$finished]);
    $serving=$insert('first','stranger',$providers['first'],$base,'serving');
    query('UPDATE queue_tickets SET started_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE booking_id=?',[$serving]);
    $positions=\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer']);
    positionCheck(count($positions)===2,'only the authenticated customer bookings are returned');
    positionCheck($positions[$mine]['status']==='waiting' && $positions[$mine]['ahead']===2,'queue count respects time, id, provider and tenant');
    positionCheck($positions[$mine]['estimated_wait_minutes']===85,'wait estimate combines completed provider duration, active remainder and tickets ahead');
    positionCheck($positions[$ownNull]['ahead']===1 && $positions[$ownNull]['estimated_wait_minutes']===null,'unassigned queue keeps its position without a misleading time estimate');
    positionCheck(!isset($positions[$older])&&!isset($positions[$otherOrg])&&!isset($positions[$otherProvider]),'no strangers are exposed');
    query("UPDATE queue_tickets SET status='called' WHERE booking_id=?",[$older]);
    positionCheck(\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer'])[$mine]['ahead']===1,'called ticket no longer waiting ahead');
    query("UPDATE queue_tickets SET status='missed' WHERE booking_id=?",[$equalBefore]);
    positionCheck(\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer'])[$mine]['ahead']===0,'missed tickets are not counted ahead');
    query("UPDATE queue_tickets SET status='called' WHERE booking_id=?",[$mine]);
    $called=\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer'])[$mine];
    positionCheck($called['status']==='called' && $called['ahead']===null,'called owner no longer has a waiting position');
    query("UPDATE bookings SET status='cancelled' WHERE id=?",[$older]);
    query("UPDATE queue_tickets SET status='waiting' WHERE booking_id=?",[$older]);
    query("UPDATE queue_tickets SET status='waiting' WHERE booking_id=?",[$mine]);
    positionCheck(\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer'])[$mine]['ahead']===0,'canceled booking never inflates queue position');
    query("UPDATE queue_tickets SET status='finished' WHERE booking_id=?",[$mine]);
    positionCheck(!isset(\Queue\Repository\CustomerBookingsRepository::fromCurrentConnection()->queuePositions($users['customer'])[$mine]),'finished ticket is not a live position');
    echo "Customer queue position and tenant/provider isolation checks passed\n";
} finally {
    if($pdo->inTransaction())$pdo->rollBack();
}
