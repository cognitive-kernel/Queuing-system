<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function alertAssert(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException($label);
}
$database=new \Queue\Infrastructure\Database(db());
$repository=new \Queue\Repository\BookingRepository($database);
$providerManagement=new \Queue\Service\ProviderManagementService($database);
$bookingMutation=new \Queue\Service\BookingMutationService($database,$repository,\availableSlots(...),\audit(...));
$suffix=bin2hex(random_bytes(6));
$date=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Absence alert','absence-alert-'.$suffix]);
$org=(int)db()->lastInsertId();
query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix,'0915'.substr($suffix,0,6).'1','Test','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
$user=(int)db()->lastInsertId();
$_SESSION=['user_id'=>$user,'last_activity'=>time(),'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$user])->fetchColumn())];
query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$user,$org]);
query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider A']);
$provider=(int)db()->lastInsertId();
query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',[$org,$date,'09:00','09:30']);
$slot=(int)db()->lastInsertId();
query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,provider_id) VALUES(?,?,0,?,?)',
    [$slot,$user,strtoupper(bin2hex(random_bytes(8))),$provider]);
$booking=(int)db()->lastInsertId();
query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',
    [$org,$date,'09:30','10:00']);
$legacySlot=(int)db()->lastInsertId();
query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,provider_id) VALUES(?,?,0,?,?)',
    [$legacySlot,$user,strtoupper(bin2hex(random_bytes(8))),$provider]);
$legacyBooking=(int)db()->lastInsertId();
$disableRejected=false;
try{$providerManagement->execute($org,'provider_disable',['provider_id'=>(string)$provider]);}
catch(RuntimeException $e){$disableRejected=$e->getCode()===409;}
alertAssert($disableRejected && (int)query('SELECT active FROM service_providers WHERE id=?',[$provider])->fetchColumn()===1,
    'legacy booking without assignment history prevents provider disable');
query('INSERT INTO booking_provider_assignments(booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by) VALUES(?,?,?,?,?,?,?,?)',[$booking,$provider,'Provider A','','','Absence alert','Absence alert',$user]);
query('INSERT INTO organization_reminders(organization_id,minutes_before) VALUES(?,60)',[$org]);
try{
    $repository->scheduleReminder($booking);
    $repository->scheduleReminder($legacyBooking);
    alertAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'initial reminder exists');
    alertAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$legacyBooking])->fetchColumn(),'legacy booking reminder exists');
    $providerManagement->execute($org,'provider_absence',['provider_id'=>(string)$provider,'date'=>$date,'start'=>'09:20','end'=>'09:40','reason'=>'Emergency']);
    alertAssert(!query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'reminder removed on absence');
    alertAssert(!query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$legacyBooking])->fetchColumn(),'legacy reminder removed on absence');
    alertAssert((int)query('SELECT COUNT(*) FROM provider_absence_cases WHERE booking_id=?',[$booking])->fetchColumn()===1,'persistent absence case created');
    alertAssert((int)query('SELECT COUNT(*) FROM provider_absence_cases WHERE booking_id=?',[$legacyBooking])->fetchColumn()===1,
        'legacy booking receives a persistent absence case');
    $alert=query("SELECT id,message,status FROM booking_sms_outbox WHERE booking_id=? AND event_type='absence'",[$booking])->fetch();
    alertAssert((bool)$alert && $alert['status']==='pending' && str_contains($alert['message'],'لغو نشده'),'absence warning queued without false cancellation');
    $legacyAlert=query("SELECT id,message,status FROM booking_sms_outbox WHERE booking_id=? AND event_type='absence'",[$legacyBooking])->fetch();
    alertAssert((bool)$legacyAlert && $legacyAlert['status']==='pending'
        && str_contains($legacyAlert['message'],'لغو نشده'),
        'absence warning is queued for legacy booking without assignment history');
    $duplicateRejected=false;
    try{$providerManagement->execute($org,'provider_absence',['provider_id'=>(string)$provider,'date'=>$date,'start'=>'09:15','end'=>'09:25','reason'=>'Duplicate']);}
    catch(RuntimeException $e){$duplicateRejected=$e->getCode()===409;}
    alertAssert($duplicateRejected,'overlapping absence rejected');
    alertAssert((int)query("SELECT COUNT(*) FROM booking_sms_outbox WHERE booking_id=? AND event_type='absence'",[$booking])->fetchColumn()===1,'duplicate alert not enqueued');
    alertAssert((int)query("SELECT COUNT(*) FROM booking_sms_outbox WHERE booking_id=? AND event_type='absence'",[$legacyBooking])->fetchColumn()===1,
        'duplicate absence does not enqueue a second legacy alert');
    $absenceId=(int)query('SELECT id FROM provider_absences WHERE provider_id=?',[$provider])->fetchColumn();
    $providerManagement->execute($org,'provider_delete_absence',['provider_id'=>(string)$provider,'row_id'=>(string)$absenceId]);
    alertAssert((bool)query("SELECT superseded_at FROM booking_sms_outbox WHERE id=?",[$alert['id']])->fetchColumn(),'unsent alert superseded after absence deletion');
    alertAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$booking])->fetchColumn(),'reminder restored after absence deletion');
    alertAssert((bool)query('SELECT booking_id FROM booking_reminders WHERE booking_id=?',[$legacyBooking])->fetchColumn(),
        'legacy reminder restored after absence deletion');
    alertAssert((int)query('SELECT COUNT(*) FROM provider_absence_cases WHERE booking_id=?',[$booking])->fetchColumn()===1,'original absence case preserved after deletion');
    alertAssert((int)query('SELECT COUNT(*) FROM provider_absence_cases WHERE booking_id=?',[$legacyBooking])->fetchColumn()===1,
        'legacy absence case remains in history after deletion');
    // A customer cancellation invalidates stale notifications without
    // erasing the persisted absence case or inventing a bank refund.
    $repository->enqueueNotification($booking,'reassigned',$date,'09:00');
    alertAssert((bool)query("SELECT id FROM booking_sms_outbox WHERE booking_id=? AND event_type='reassigned'",[$booking])->fetchColumn(),'reassignment message is pending before cancellation');
    $reassignment=(int)query("SELECT id FROM booking_sms_outbox WHERE booking_id=? AND event_type='reassigned' ORDER BY id DESC LIMIT 1",[$booking])->fetchColumn();
    $warning=(int)query("SELECT id FROM booking_sms_outbox WHERE booking_id=? AND event_type='absence' ORDER BY id DESC LIMIT 1",[$booking])->fetchColumn();
    // Restore a queued, unsent alert for cancellation-path regression testing.
    query("UPDATE booking_sms_outbox SET superseded_at=NULL,status='pending' WHERE id=?",[$warning]);
    $bookingMutation->cancelCustomerBooking($booking,$user);
    alertAssert((bool)query('SELECT superseded_at FROM booking_sms_outbox WHERE id=?',[$reassignment])->fetchColumn(),'cancellation supersedes reassignment message');
    alertAssert((bool)query('SELECT superseded_at FROM booking_sms_outbox WHERE id=?',[$warning])->fetchColumn(),'cancellation supersedes absence message');
    alertAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===0,'cancellation releases slot capacity');
    alertAssert((int)query('SELECT COUNT(*) FROM provider_absence_cases WHERE booking_id=?',[$booking])->fetchColumn()===1,'cancellation preserves historical absence case');
    echo "Emergency absence notification checks passed\n";
} finally {
    foreach([$booking,$legacyBooking] as $cleanupBooking){
        query('DELETE FROM booking_sms_outbox WHERE booking_id=?',[$cleanupBooking]);
        query('DELETE FROM booking_reminders WHERE booking_id=?',[$cleanupBooking]);
        query('DELETE FROM provider_absence_cases WHERE booking_id=?',[$cleanupBooking]);
    }
    query('DELETE FROM provider_absences WHERE provider_id=?',[$provider]);
    query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$booking]);
    query('DELETE FROM bookings WHERE id IN (?,?)',[$booking,$legacyBooking]);
    query('DELETE FROM slots WHERE id IN (?,?)',[$slot,$legacySlot]);
    query('DELETE FROM organization_reminders WHERE organization_id=?',[$org]);
    query('DELETE FROM service_providers WHERE id=?',[$provider]);
    query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
    query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
    query('DELETE FROM organizations WHERE id=?',[$org]);
    query('DELETE FROM users WHERE id=?',[$user]);
}
