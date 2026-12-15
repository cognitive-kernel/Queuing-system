<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

/**
 * Queue state-machine regression: cannot start before call and only one
 * simultaneous service per specialist. Uses MySQL, with real row locks.
 */
function queueAssert(bool $ok,string $label): void
{
    if(!$ok)throw new RuntimeException($label);
}
$pdo=db();
$suffix=bin2hex(random_bytes(6));
$org=0;
try{
    $pdo->beginTransaction();
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Queue flow','queue-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
        ['queue-'.$suffix,'0914'.substr($suffix,0,7),'Queue','Tester',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider']);
    $provider=(int)$pdo->lastInsertId();
    $date=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,3,2,0)',
        [$org,$date,'09:00','09:30']);
    $slot=(int)$pdo->lastInsertId();
    $tickets=[];
    for($i=0;$i<2;$i++){
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',
            [$slot,$user,strtoupper(bin2hex(random_bytes(8)))]);
        $booking=(int)$pdo->lastInsertId();
        query('INSERT INTO queue_tickets(booking_id,organization_id,provider_id,public_number,queued_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',
            [$booking,$org,$provider,strtoupper(bin2hex(random_bytes(6)))]);
        $tickets[]=['booking'=>$booking,'ticket'=>(int)$pdo->lastInsertId()];
    }
    $repository=new Queue\Repository\QueueTicketRepository(new Queue\Infrastructure\Database($pdo));
    $rejected=false;
    try{$repository->transition($org,$tickets[0]['booking'],$user,'serve');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    queueAssert($rejected,'cannot serve waiting ticket without calling');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()==='waiting',
        'rejected transition does not mutate ticket');
    $repository->transition($org,$tickets[0]['booking'],$user,'call');
    $rejected=false;
    try{$repository->transition($org,$tickets[1]['booking'],$user,'call');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    queueAssert($rejected,'provider cannot be called for a second ticket while first is called');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[1]['ticket']])->fetchColumn()==='waiting',
        'blocked second call keeps ticket waiting');
    queueAssert((int)query("SELECT COUNT(*) FROM queue_events WHERE ticket_id=? AND event_type='call'",[$tickets[1]['ticket']])->fetchColumn()===0,
        'blocked second call writes no event');
    $rejected=false;
    try{$repository->transition($org,$tickets[1]['booking'],$user,'mark_missed');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    queueAssert($rejected,'cannot mark an uncalled waiting ticket as missed');
    $repository->transition($org,$tickets[0]['booking'],$user,'mark_missed');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()==='missed',
        'called ticket becomes missed without altering reception');
    queueAssert((int)query("SELECT COUNT(*) FROM queue_events WHERE ticket_id=? AND event_type='mark_missed'",[$tickets[0]['ticket']])->fetchColumn()===1,
        'missed queue event is persisted');
    $rejected=false;
    try{$repository->transition($org,$tickets[0]['booking'],$user,'serve');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    queueAssert($rejected,'cannot serve a missed ticket without another call');
    $repository->transition($org,$tickets[0]['booking'],$user,'requeue_missed');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()==='waiting',
        'missed ticket returns to waiting without new booking');
    queueAssert(query('SELECT called_at FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()===null,
        'returning missed ticket clears previous call timestamp');
    $repository->transition($org,$tickets[0]['booking'],$user,'call');
    $repository->transition($org,$tickets[0]['booking'],$user,'requeue');
    $repository->transition($org,$tickets[1]['booking'],$user,'call');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[1]['ticket']])->fetchColumn()==='called',
        'requeue frees provider call capacity');
    $repository->transition($org,$tickets[1]['booking'],$user,'serve');
    $rejected=false;
    try{$repository->transition($org,$tickets[0]['booking'],$user,'call');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    queueAssert($rejected,'provider cannot call a second ticket while serving');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()==='waiting',
        'blocked call during service stays waiting');
    $repository->transition($org,$tickets[1]['booking'],$user,'finish');
    $repository->transition($org,$tickets[0]['booking'],$user,'call');
    $repository->transition($org,$tickets[0]['booking'],$user,'serve');
    queueAssert(query('SELECT status FROM queue_tickets WHERE id=?',[$tickets[0]['ticket']])->fetchColumn()==='serving',
        'provider can call and serve next ticket after previous service finishes');
    queueAssert((int)query("SELECT COUNT(*) FROM queue_events WHERE ticket_id=? AND event_type='serve'",[$tickets[0]['ticket']])->fetchColumn()===1,
        'only accepted service transition writes event');
    $crossTenant=false;
    try{$repository->transition($org+100000,$tickets[1]['booking'],$user,'finish');}
    catch(RuntimeException $e){$crossTenant=$e->getCode()===409;}
    queueAssert($crossTenant,'queue state changes remain tenant scoped');
    $pdo->rollBack();
    echo "Queue state and provider concurrency checks passed\n";
}catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    throw $e;
}
