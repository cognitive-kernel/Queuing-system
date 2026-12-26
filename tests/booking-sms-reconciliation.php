<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function smsReconcileCheck(bool $ok,string $label):void
{
    if(!$ok)throw new RuntimeException('M07 SMS reconciliation: '.$label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$slots=[];$bookings=[];$notifications=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['SMS reconcile '.$name,'sms-reconcile-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
        ['sms-reconcile-manager-'.$suffix,'SMS','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
    $users['manager']=(int)$pdo->lastInsertId();
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['mine']]);

    $day=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
        [$orgs['mine'],$day,'10:00','10:30',100000]);
    $slots[]=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
        [$slots[0],$users['manager'],100000,strtoupper(bin2hex(random_bytes(8)))]);
    $bookings[]=(int)$pdo->lastInsertId();

    $login=static function(int $id):void{
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $insertNotification=static function(string $status,string $claim,int $attempts=1,?string $superseded=null)
        use($pdo,$bookings,&$notifications):int{
        query("INSERT INTO booking_sms_outbox
            (booking_id,mobile,message,event_type,status,attempts,next_attempt_at,claimed_at,sent_at,superseded_at)
            VALUES(?,'09120000000','fixture','created',?,?,UTC_TIMESTAMP(),?,NULL,?)",
            [$bookings[0],$status,$attempts,$claim,$superseded]);
        $id=(int)$pdo->lastInsertId();
        $notifications[]=$id;
        return $id;
    };

    $service=new \Queue\Service\BookingSmsReconciliationService(new \Queue\Infrastructure\Database($pdo));
    $login($users['manager']);

    $fresh=$insertNotification('sending',gmdate('Y-m-d H:i:s'),1);
    $freshRejected=false;
    try{$service->reconcile($orgs['mine'],$fresh,'accepted','Provider record checked','provider-ticket-fresh');}
    catch(RuntimeException $e){$freshRejected=$e->getCode()===409;}
    smsReconcileCheck($freshRejected,'a recent worker claim cannot be manually reconciled');

    $stale=$insertNotification('sending',gmdate('Y-m-d H:i:s',time()-660),1);
    $notAccepted=$service->reconcile($orgs['mine'],$stale,'not-accepted',
        'Provider history confirms no acceptance','provider-ticket-1001');
    smsReconcileCheck($notAccepted['status']==='failed' && $notAccepted['decision']==='not-accepted',
        'independent non-acceptance evidence changes stale dispatch to failed');
    $row=query('SELECT status,claimed_at,sent_at FROM booking_sms_outbox WHERE id=?',[$stale])->fetch();
    smsReconcileCheck($row['status']==='failed' && $row['claimed_at']===null && $row['sent_at']===null,
        'failed reconciliation clears claim without inventing a sent timestamp');
    smsReconcileCheck((int)query('SELECT COUNT(*) FROM booking_sms_reconciliation_events WHERE notification_id=? AND decision=? AND evidence_reference=?',
        [$stale,'not-accepted','provider-ticket-1001'])->fetchColumn()===1,
        'decision, reason and evidence are retained in the append-only ledger');

    $repository=new \Queue\Repository\BookingNotificationsRepository(new \Queue\Infrastructure\Database($pdo));
    smsReconcileCheck($repository->retryFailed($orgs['mine'],$stale),
        'only the reconciled failed notification can return to the retry queue');
    query("UPDATE booking_sms_outbox SET status='sending',attempts=2,claimed_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 11 MINUTE) WHERE id=?",
        [$stale]);
    $accepted=$service->reconcile($orgs['mine'],$stale,'accepted',
        'Provider history confirms acceptance on retry','provider-ticket-1002');
    $row=query('SELECT status,claimed_at,sent_at FROM booking_sms_outbox WHERE id=?',[$stale])->fetch();
    smsReconcileCheck($accepted['status']==='sent' && $row['status']==='sent'
        && $row['claimed_at']===null && $row['sent_at']!==null,
        'provider acceptance on a later attempt is recorded as sent');
    smsReconcileCheck((int)query('SELECT COUNT(*) FROM booking_sms_reconciliation_events WHERE notification_id=?',[$stale])->fetchColumn()===2,
        'each manual reconciliation attempt is preserved separately');
    smsReconcileCheck((int)query('SELECT COUNT(*) FROM booking_sms_reconciliation_events WHERE notification_id=? AND attempts=2 AND decision=?',
        [$stale,'accepted'])->fetchColumn()===1,
        'later attempt count and decision are recorded accurately');

    $invalid=false;
    try{$service->reconcile($orgs['mine'],$fresh,'accepted','bad','');}
    catch(RuntimeException $e){$invalid=$e->getCode()===422;}
    smsReconcileCheck($invalid,'evidence reference and documented reason are mandatory');

    $crossTenant=false;
    try{$service->reconcile($orgs['other'],$stale,'accepted','Cross tenant','provider-ticket-1003');}
    catch(RuntimeException $e){$crossTenant=$e->getCode()===403;}
    smsReconcileCheck($crossTenant,'a manager cannot reconcile another organization notification');

    smsReconcileCheck((int)query("SELECT COUNT(*) FROM audit_logs WHERE organization_id=? AND action='booking.sms.reconciled'",
        [$orgs['mine']])->fetchColumn()===2,
        'each successful manager decision is included in the organization audit log');

    echo "M07 SMS manager reconciliation, provider evidence, stale claims, retry and append-only history passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($notifications as $id)query('DELETE FROM booking_sms_reconciliation_events WHERE notification_id=?',[$id]);
    foreach($notifications as $id)query('DELETE FROM booking_sms_outbox WHERE id=?',[$id]);
    foreach($bookings as $id)query('DELETE FROM bookings WHERE id=?',[$id]);
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($orgs as $id)query('DELETE FROM organization_users WHERE organization_id=?',[$id]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
