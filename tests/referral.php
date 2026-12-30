<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function referralCheck(bool $valid,string $label): void {
    if (!$valid) throw new RuntimeException($label);
}

$pdo=db();
$pdo->exec('ALTER TABLE booking_provider_assignments DROP CHECK chk_booking_provider_assignment_reason, DROP CHECK chk_booking_provider_assignment_consent, DROP COLUMN previous_provider_id, DROP COLUMN reason, DROP COLUMN customer_consent_recorded');
if((int)query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='booking_resource_assignment_history' AND column_name='reason'")->fetchColumn()>0) {
    $pdo->exec('ALTER TABLE booking_resource_assignment_history DROP COLUMN reason');
}
$assignmentReasonMigration=file_get_contents(dirname(__DIR__).'/database/migrations/073_manual_assignment_reasons.sql');
if(!is_string($assignmentReasonMigration)||$assignmentReasonMigration==='')throw new RuntimeException('manual assignment reason migration is missing');
$pdo->exec($assignmentReasonMigration);
$consentAuditMigration=file_get_contents(dirname(__DIR__).'/database/migrations/077_provider_assignment_customer_consent.sql');
if(!is_string($consentAuditMigration)||$consentAuditMigration==='')throw new RuntimeException('provider assignment consent migration is missing');
$pdo->exec($consentAuditMigration);
$automaticResourceMigration=file_get_contents(dirname(__DIR__).'/database/migrations/078_automatic_resource_assignment_history.sql');
if(!is_string($automaticResourceMigration)||$automaticResourceMigration==='')throw new RuntimeException('automatic resource assignment migration is missing');
$pdo->exec("ALTER TABLE booking_resource_assignment_history MODIFY COLUMN selection_method ENUM('manual') NOT NULL DEFAULT 'manual'");
$pdo->exec($automaticResourceMigration);
$resourceMethodType=query("SELECT column_type FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='booking_resource_assignment_history' AND column_name='selection_method'")->fetchColumn();
referralCheck(is_string($resourceMethodType) && str_contains($resourceMethodType,'automatic'),
    'migration 078 upgrades legacy manual-only resource history to include automatic selection');
referralCheck((int)query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='booking_resource_assignment_history' AND column_name='selection_method'")->fetchColumn()===1,
    'automatic resource assignment migration preserves the assignment history contract');
$providerServiceHistoryMigration=file_get_contents(dirname(__DIR__).'/database/migrations/079_provider_service_assignment_history.sql');
if(!is_string($providerServiceHistoryMigration)||$providerServiceHistoryMigration==='')throw new RuntimeException('provider service assignment history migration is missing');
$pdo->exec('DROP TABLE IF EXISTS provider_service_assignment_history');
$pdo->exec($providerServiceHistoryMigration);
referralCheck((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='provider_service_assignment_history'")->fetchColumn()===1,
    'migration 079 creates append-only provider service change history');
$serviceTypeHistoryMigration=file_get_contents(dirname(__DIR__).'/database/migrations/080_service_type_change_history.sql');
if(!is_string($serviceTypeHistoryMigration)||$serviceTypeHistoryMigration==='')throw new RuntimeException('service type change history migration is missing');
$pdo->exec('DROP TABLE IF EXISTS service_type_change_history');
$pdo->exec($serviceTypeHistoryMigration);
referralCheck((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='service_type_change_history'")->fetchColumn()===1,
    'migration 080 creates append-only service catalog history');
$resourceServiceHistoryMigration=file_get_contents(dirname(__DIR__).'/database/migrations/081_resource_service_mapping_history.sql');
if(!is_string($resourceServiceHistoryMigration)||$resourceServiceHistoryMigration==='')throw new RuntimeException('resource service mapping history migration is missing');
$pdo->exec('DROP TABLE IF EXISTS resource_service_mapping_history');
$pdo->exec($resourceServiceHistoryMigration);
referralCheck((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='resource_service_mapping_history'")->fetchColumn()===1,
    'migration 081 creates append-only resource service mapping history');
$resourceServiceHistoryMigration=file_get_contents(dirname(__DIR__).'/database/migrations/081_resource_service_mapping_history.sql');
if(!is_string($resourceServiceHistoryMigration)||$resourceServiceHistoryMigration==='')throw new RuntimeException('resource service mapping history migration is missing');
$pdo->exec('DROP TABLE IF EXISTS resource_service_mapping_history');
$pdo->exec($resourceServiceHistoryMigration);
referralCheck((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='resource_service_mapping_history'")->fetchColumn()===1,
    'migration 081 creates append-only resource service mapping history');
referralCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE customer_consent_recorded<>0')->fetchColumn()===0,
    'legacy assignment history is retained without inventing historical customer consent');
$suffix=bin2hex(random_bytes(6));
$date=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Referral test','referral-test-'.$suffix]);
$org=(int)$pdo->lastInsertId();
query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix,'0912'.substr($suffix,0,7),'Test','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
$user=(int)$pdo->lastInsertId();
$_SESSION=['user_id'=>$user,'last_activity'=>time(),'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$user])->fetchColumn())];
query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$user,$org]);
query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',[$org,$date,'09:00','09:30']);
$slot=(int)$pdo->lastInsertId();
query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',[$slot,$user,strtoupper(bin2hex(random_bytes(8)))]);
$booking=(int)$pdo->lastInsertId();
$legacySlot=0;$legacyBooking=0;
query('INSERT INTO organization_referral_policies(organization_id,enabled,allow_single,allow_group,allow_direct) VALUES(?,1,1,1,1)',[$org]);
foreach(['A','B'] as $name){
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider '.$name]);
    $provider[$name]=(int)$pdo->lastInsertId();
    $weekday=((int)(new DateTimeImmutable($date))->format('w')+1)%7;
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?, ?,1)',[$provider[$name],$weekday,'09:00','10:00']);
}
$service=new Queue\Service\ProviderAssignmentService(new Queue\Infrastructure\Database($pdo));
$reject=static function(callable $action,int $status):void {
    try{$action();}catch(RuntimeException $e){if($e->getCode()===$status)return;throw $e;}
    throw new RuntimeException('Expected rejection '.$status);
};
try {
    $service->assign($org,$booking,$provider['A'],false,0);
    referralCheck((int)query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn()===$provider['A'],'initial assignment');
    $initialAssignment=query('SELECT previous_provider_id,reason FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetch();
    referralCheck($initialAssignment && $initialAssignment['previous_provider_id']===null && $initialAssignment['reason']===null,
        'initial provider assignment does not require a correction reason');
    referralCheck((int)query('SELECT customer_consent_recorded FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn()===0,
        'initial assignment does not claim customer consent for a reassignment');
    $pdo->beginTransaction();
    try {
        query('UPDATE booking_provider_assignments SET customer_consent_recorded=2 WHERE booking_id=?',[$booking]);
        $pdo->rollBack();
        throw new RuntimeException('Database must reject invalid provider consent audit values');
    } catch (PDOException $exception) {
        if($pdo->inTransaction())$pdo->rollBack();
        referralCheck(true,'provider consent audit accepts only boolean values');
    }

    // A payment hold reserves the provider selected for checkout. Referral
    // must wait until the payment outcome is known, just like resource changes.
    $holdToken=bin2hex(random_bytes(32));
    query(
        "INSERT INTO booking_payment_intents
         (public_token,organization_id,customer_id,slot_id,booking_id,provider_id,
          provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,
          capacity_reserved,status,expires_at)
         VALUES(?,?,?,?,?,?,?,'zarinpal','referral-hold-fixture',10000,100,10000,1,'held',
                DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",
        [$holdToken,$org,$user,$slot,$booking,$provider['A'],$org]
    );
    $reject(fn()=>$service->assign($org,$booking,$provider['B'],true,$provider['A'],'تغییر ارائه‌دهنده با رضایت مشتری'),409);
    referralCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$booking])->fetchColumn()===1,
        'active payment hold prevents provider reassignment without changing history');
    query('DELETE FROM booking_payment_intents WHERE public_token=?',[$holdToken]);

    $pdo->beginTransaction();
    try {
        query('UPDATE booking_provider_assignments SET previous_provider_id=?,reason=NULL WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$provider['A'],$booking]);
        $pdo->rollBack();
        throw new RuntimeException('Database must reject provider reassignment history without a reason');
    } catch (PDOException $exception) {
        if($pdo->inTransaction())$pdo->rollBack();
        referralCheck(true,'database check rejects provider reassignment without a reason');
    }
    $reject(fn()=>$service->assign($org,$booking,$provider['B'],false,$provider['A']),422);
    $reject(fn()=>$service->assign($org,$booking,$provider['B'],true,$provider['A']),422);
    $reject(fn()=>$service->assign($org,$booking,$provider['B'],true,0),409);
    referralCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$booking])->fetchColumn()===1,'rejected changes do not write');
    // Provider referral time checks must be anchored to Tehran even when PHP
    // runs with a different default server timezone.
    $beforeTimezone=date_default_timezone_get();
    date_default_timezone_set('Pacific/Honolulu');
    try {
        $service->assign($org,$booking,$provider['B'],true,$provider['A'],'تغییر ارائه‌دهنده با رضایت مشتری');
    } finally {
        date_default_timezone_set($beforeTimezone);
    }
    // Replayed stale assignment must not create another history row.
    referralCheck((int)query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn()===$provider['B'],'consented reassignment');
    $reassignment=query('SELECT previous_provider_id,reason FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetch();
    referralCheck($reassignment && (int)$reassignment['previous_provider_id']===$provider['A']
        && $reassignment['reason']==='تغییر ارائه‌دهنده با رضایت مشتری',
        'provider reassignment records previous provider and manager reason');
    referralCheck((int)query('SELECT customer_consent_recorded FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn()===1,
        'provider reassignment records the manager-attested customer consent in its own history row');
    referralCheck((int)query("SELECT COUNT(*) FROM booking_sms_outbox WHERE booking_id=? AND event_type='reassigned'",[$booking])->fetchColumn()===1,'reassignment notification queued');
    $reject(fn()=>$service->assign($org,$booking,$provider['A'],true,$provider['A']),409);
    // Reassignment must not leave the original provider holding capacity.
    $availability=new Queue\Repository\ProviderAvailabilityRepository(new Queue\Infrastructure\Database($pdo));
    referralCheck($availability->available($provider['A'],0,$date,'09:00','09:30'),'old provider capacity released after referral');
    referralCheck(!$availability->available($provider['B'],0,$date,'09:00','09:30'),'new provider capacity consumed after referral');
    // Service-linked referrals must respect eligibility and immutable price.
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,30,100)',[$org,'Referral service']);
    $serviceId=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,0,1)',[$provider['B'],$serviceId]);
    query('UPDATE bookings SET service_id=? WHERE id=?',[$serviceId,$booking]);
    $reject(fn()=>$service->assign($org,$booking,$provider['A'],true,$provider['B'],'تغییر آزمایشی ارائه‌دهنده'),409);
    query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,100,1)',[$provider['A'],$serviceId]);
    $reject(fn()=>$service->assign($org,$booking,$provider['A'],true,$provider['B'],'تغییر ارائه‌دهنده آزمایشی'),409);
    query('UPDATE provider_services SET fee_override_irr=0 WHERE provider_id=? AND service_id=?',[$provider['A'],$serviceId]);
    $service->assign($org,$booking,$provider['A'],true,$provider['B'],'تغییر ارائه‌دهنده با تعرفه یکسان');
    referralCheck((int)query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn()===$provider['A'],'qualified same-fee service reassignment');

    // Legacy bookings may have an initial provider snapshot but no assignment
    // history. Reassignment must still be treated as a provider change.
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,0)',
        [$org,$date,'09:30','10:00']);
    $legacySlot=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,provider_id) VALUES(?,?,0,?,?)',
        [$legacySlot,$user,strtoupper(bin2hex(random_bytes(8))),$provider['A']]);
    $legacyBooking=(int)$pdo->lastInsertId();
    referralCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$legacyBooking])->fetchColumn()===0,
        'legacy fixture starts without assignment history');
    $reject(fn()=>$service->assign($org,$legacyBooking,$provider['B'],false,$provider['A']),422);
    referralCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$legacyBooking])->fetchColumn()===0,
        'legacy provider reassignment without customer consent is rejected');
    $service->assign($org,$legacyBooking,$provider['B'],true,$provider['A'],'تغییر ارائه‌دهنده با رضایت مشتری');
    $legacyRevision=query('SELECT previous_provider_id,reason,customer_consent_recorded FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$legacyBooking])->fetch();
    referralCheck($legacyRevision && (int)$legacyRevision['previous_provider_id']===$provider['A']
        && $legacyRevision['reason']==='تغییر ارائه‌دهنده با رضایت مشتری'
        && (int)$legacyRevision['customer_consent_recorded']===1,
        'legacy provider snapshot and manager-attested consent are preserved in reassignment history');
    echo "Provider referral checks passed\n";
} finally {
    foreach([$booking,$legacyBooking] as $cleanupBooking){
        if($cleanupBooking<1)continue;
        query('DELETE FROM booking_sms_outbox WHERE booking_id=?',[$cleanupBooking]);
        query('DELETE FROM booking_reminders WHERE booking_id=?',[$cleanupBooking]);
        query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$cleanupBooking]);
        query('DELETE FROM bookings WHERE id=?',[$cleanupBooking]);
    }
    query('DELETE FROM provider_services WHERE service_id IN (SELECT id FROM service_types WHERE organization_id=?)',[$org]);
    query('DELETE FROM service_types WHERE organization_id=?',[$org]);
    foreach($provider as $id){query('DELETE FROM provider_weekly_hours WHERE provider_id=?',[$id]);}
    query('DELETE FROM service_providers WHERE organization_id=?',[$org]);
    query('DELETE FROM slots WHERE organization_id=?',[$org]);
    query('DELETE FROM organization_referral_policies WHERE organization_id=?',[$org]);
    query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
    query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
    query('DELETE FROM organizations WHERE id=?',[$org]);
    query('DELETE FROM users WHERE id=?',[$user]);
}
