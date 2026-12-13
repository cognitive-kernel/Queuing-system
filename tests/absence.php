<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core.php';
require_once dirname(__DIR__).'/src/services/providers.php';
require_once dirname(__DIR__).'/src/repositories/providers.php';
require_once dirname(__DIR__).'/src/services/manage-booking.php';

function checkCase(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}

function rejected(callable $action, int $code): void
{
    try {
        $action();
    } catch (RuntimeException $error) {
        if ($error->getCode() === $code) return;
        throw $error;
    }
    throw new RuntimeException("Expected $code");
}

$key = bin2hex(random_bytes(6));
$hash = password_hash($key, PASSWORD_DEFAULT);
query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)', [$key,$key,'Test','Manager',$hash]);
$user = (int)db()->lastInsertId();
$_SESSION = ['user_id'=>$user,'last_activity'=>time(),'password_fingerprint'=>passwordFingerprint($hash)];
query('INSERT INTO organizations(name,slug) VALUES(?,?)', ['Test','absence-'.$key]);
$org = (int)db()->lastInsertId();
query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')", [$user,$org]);
$date = date('Y-m-d',strtotime('+3 days'));
query('INSERT INTO organization_reminders VALUES(?,60)', [$org]);
query("INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,'09:00','11:00',30,2,10000)", [$org,weekday($date)]);
foreach (['A','B'] as $name) {
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)', [$org,$name]);
    $people[$name] = (int)db()->lastInsertId();
    query("INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,'09:00','10:00',1)", [$people[$name],weekday($date)]);
}
createBooking($org,$date,'09:00',$user);
$id = (int)query('SELECT id FROM bookings WHERE customer_id=?',[$user])->fetchColumn();
$service = new Queue\Service\ProviderAssignmentService(new Queue\Infrastructure\Database(db()));
$service->assign($org,$id,$people['A']);
$input = ['provider_id'=>$people['A'],'date'=>$date,'start'=>'09:00','end'=>'09:30'];
$reminder = fn()=>query('SELECT due_at FROM booking_reminders WHERE booking_id=?',[$id])->fetchColumn();
$events = fn()=>query("SELECT event_type FROM booking_sms_outbox WHERE booking_id=? AND event_type<>'created' AND superseded_at IS NULL",[$id])->fetchAll(PDO::FETCH_COLUMN);
checkCase((bool)$reminder(),'initial reminder');
manageProvider($org,'provider_absence',$input);
manageProvider($org,'provider_absence',array_replace($input,['start'=>'09:10']));
checkCase(count(providerAbsenceCases($org))===2 && count(providerAbsenceConflicts($org))===1,'overlapping case history');
checkCase(!$reminder() && $events()===['absence'],'one warning and no reminder');
foreach (managedProviderAbsences($org) as $index=>$absence) {
    manageProvider($org,'provider_delete_absence',$input+['row_id'=>$absence['id']]);
    if (!$index) checkCase(!$reminder() && $events()===['absence'],'partial recovery');
}
checkCase((bool)$reminder() && $events()===['restored'],'last absence cleared');
manageProvider($org,'provider_absence',$input);
rejected(fn()=>$service->assign($org,$id,$people['B'],false,$people['A']),422);
rejected(fn()=>$service->assign($org,$id,$people['B'],true,0),409);
$service->assign($org,$id,$people['B'],true,$people['A']);
checkCase((bool)$reminder() && $events()===['reassigned'] && !providerAbsenceConflicts($org),'consented replacement');
rejected(fn()=>changeManagedBooking($org,$id,'move',$date,'10:00'),409);
query('UPDATE weekly_hours SET price_irr=20000 WHERE organization_id=?',[$org]);
rejected(fn()=>changeManagedBooking($org,$id,'move',$date,'09:30'),409);
query('UPDATE weekly_hours SET price_irr=10000 WHERE organization_id=?',[$org]);
changeManagedBooking($org,$id,'move',$date,'09:30');
checkCase($events()===['move'] && (int)query('SELECT fee_irr FROM bookings WHERE id=?',[$id])->fetchColumn()===10000,'move preserves price');
checkCase(array_map('intval',query('SELECT booked_count FROM slots WHERE organization_id=? ORDER BY start_time',[$org])->fetchAll(PDO::FETCH_COLUMN))===[0,1],'atomic slot change');

require_once dirname(__DIR__).'/src/repositories/customer-bookings.php';
$db = new Queue\Infrastructure\Database(db());
$queue = new Queue\Repository\QueueTicketRepository($db);
query("INSERT INTO queue_displays(organization_id,title,token_hash) VALUES(?,'Test',?)",[$org,hash('sha256',$key)]);
$displayId = (int)db()->lastInsertId();
query('INSERT INTO queue_display_providers(display_id,provider_id) VALUES(?,?)',[$displayId,$people['B']]);
$display = query('SELECT * FROM queue_displays WHERE id=?',[$displayId])->fetch();
$snapshot = fn()=>(new Queue\Repository\DisplayRepository($db))->snapshot($display,'0');
db()->beginTransaction();
query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
$queue->admit($org,$id,$user);
$queue->transition($org,$id,$user,'call');
db()->commit();
checkCase(count($snapshot()['events'])===1 && customerBookings($user)[0]['queue_status']==='called','visible call');
manageProvider($org,'provider_absence',['provider_id'=>$people['B'],'date'=>$date,'start'=>'09:30','end'=>'10:00']);
$customer = customerBookings($user)[0];
checkCase($customer['absent'] && $customer['queue_status']==='waiting','call withdrawn');
checkCase(!$snapshot()['events'] && !$snapshot()['groups'][0]['tickets'],'suppress display and sound');
$reception = new Queue\Service\ReceptionService($db);
rejected(fn()=>$reception->execute($org,$id,'call',[]),409);
checkCase(!customerBookings(0),'customer isolation');

query('DELETE FROM queue_display_providers WHERE display_id=?',[$displayId]);
query('DELETE FROM queue_displays WHERE id=?',[$displayId]);
query('DELETE FROM queue_events WHERE ticket_id IN (SELECT id FROM queue_tickets WHERE booking_id=?)',[$id]);
query('DELETE FROM queue_tickets WHERE booking_id=?',[$id]);
query('DELETE FROM booking_sms_outbox WHERE booking_id=?',[$id]);
query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$id]);
query('DELETE FROM provider_absence_cases WHERE booking_id=?',[$id]);
query('DELETE FROM bookings WHERE id=?',[$id]);
foreach ($people as $person) {
    query('DELETE FROM provider_absences WHERE provider_id=?',[$person]);
    query('DELETE FROM provider_weekly_hours WHERE provider_id=?',[$person]);
}
query('DELETE FROM service_providers WHERE organization_id=?',[$org]);
query('DELETE FROM slots WHERE organization_id=?',[$org]);
query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
query('DELETE FROM organizations WHERE id=?',[$org]);
query('DELETE FROM users WHERE id=?',[$user]);
