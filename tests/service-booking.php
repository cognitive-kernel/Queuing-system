<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function serviceCheck(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}

$pdo=db();
$database=new \Queue\Infrastructure\Database($pdo);
$publicServiceOfferings=new \Queue\Repository\PublicServiceOfferingsRepository($database);
$pdo->beginTransaction();
try {
    $suffix=bin2hex(random_bytes(6));
    $date=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Service A','service-a-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Service B','service-b-'.$suffix]);
    $otherOrg=(int)$pdo->lastInsertId();
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix,'0912'.substr($suffix,0,7),'Customer','Test',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$org,'Provider A','Doctor','Room 1']);
    $provider=(int)$pdo->lastInsertId();
    $weekday=((int)(new DateTimeImmutable($date))->format('w')+1)%7;
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$provider,$weekday,'09:00','10:00',1]);
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,?,?)',[$org,'Service test',30,250000]);
    $service=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,1)',[$provider,$service,300000]);
    query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$org,'Provider B','Doctor','Room 2']);
    $cheaperProvider=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$cheaperProvider,$weekday,'09:00','10:00',1]);
    query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,1)',[$cheaperProvider,$service,200000]);
    query('INSERT INTO provider_specialties(organization_id,name) VALUES(?,?)',[$org,'کاشت ناخن']);
    $specialty=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$provider,$specialty]);
    query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$cheaperProvider,$specialty]);
    query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$org,'Provider C','Doctor','Room 3']);
    $tieProvider=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$tieProvider,$weekday,'09:00','10:00',1]);
    query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,1)',[$tieProvider,$service,200000]);
    query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$org,$tieProvider,$specialty]);
    $preview=$publicServiceOfferings->publicBookingOfferings($org,$date,[['start'=>'09:00','end'=>'09:30','remaining'=>1]],['mode'=>'free','percent'=>30]);
    serviceCheck(count($preview)===1 && $preview[0]['specialties']==='کاشت ناخن','specialty visible in customer booking choices');
    serviceCheck((int)$preview[0]['provider_id']===$cheaperProvider && (int)$preview[0]['price']['total_irr']===200000,'public booking automatically selects the lowest-priced eligible provider');
    // Shared resource capacity is independent from provider capacity and
    // scoped to the current business unit.
    query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,?,?)',[$org,'صندلی ۱','chair',1]);
    $chair=(int)$pdo->lastInsertId();
    query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,?,?)',[$otherOrg,'صندلی ۱','chair',1]);
    $foreignChair=(int)$pdo->lastInsertId();
    query('INSERT INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',[$org,$chair,$service]);
    $preview=$publicServiceOfferings->publicBookingOfferings($org,$date,[['start'=>'09:00','end'=>'09:30','remaining'=>1]],['mode'=>'free','percent'=>30]);
    serviceCheck(count($preview)===1 && (int)$preview[0]['resource_id']===$chair,'public booking automatically selects an available qualified resource');
    serviceCheck((int)$preview[0]['provider_id']===$cheaperProvider,'public booking keeps the lowest-priced provider after resource matching');
    $db=new Queue\Infrastructure\Database($pdo);
    $bookings=new Queue\Repository\BookingRepository($db);
    $availability=new Queue\Repository\ProviderAvailabilityRepository($db);
    $resources=new Queue\Repository\ResourceAvailabilityRepository($db);
    // One-off provider opening is independent of the weekly schedule.
    $otherDate=(new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
    serviceCheck(!$availability->available($provider,0,$otherDate,'10:00','10:30'),
        'provider outside weekly hours is unavailable before date opening');
    query('INSERT INTO provider_date_openings(organization_id,provider_id,opening_date,start_time,end_time,capacity,note) VALUES(?,?,?,?,?,?,?)',
        [$org,$provider,$otherDate,'10:00','11:00',1,'Extra shift']);
    serviceCheck($availability->available($provider,0,$otherDate,'10:00','10:30'),
        'date-specific shift enables provider only on selected date');
    serviceCheck(!$availability->available($provider,0,$otherDate,'09:45','10:15'),
        'partial coverage cannot cross the date opening boundary');
    serviceCheck(!$availability->available($provider,0,$date,'10:00','10:30'),
        'extra shift cannot spill to a different date');
    query('INSERT INTO provider_absences(provider_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?)',
        [$provider,$otherDate,'10:15','10:45','Emergency']);
    serviceCheck(!$availability->available($provider,0,$otherDate,'10:00','10:30'),
        'provider absence always overrides date opening');
    query('DELETE FROM provider_absences WHERE provider_id=? AND absence_date=?',[$provider,$otherDate]);
    serviceCheck($availability->available($provider,0,$otherDate,'10:00','10:30'),
        'removing absence restores date opening');
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',
        [$org,$otherDate,'10:00','10:30',2,1,300000]);
    $extraSlot=(int)$pdo->lastInsertId();
    query('INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,provider_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,expires_at) VALUES(?,?,?,?,?,?,"zarinpal",?,300000,100,300000,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))',
        [bin2hex(random_bytes(32)),$org,$user,$extraSlot,$provider,$org,'test-only-no-key']);
    serviceCheck(!$availability->available($provider,0,$otherDate,'10:00','10:30'),
        'initial bank hold occupies one-off provider capacity');
    query('DELETE FROM booking_payment_intents WHERE slot_id=?',[$extraSlot]);
    query('DELETE FROM slots WHERE id=?',[$extraSlot]);
    serviceCheck($availability->available($provider,0,$otherDate,'10:00','10:30'),
        'provider availability restored after hold removal');
    query('DELETE FROM provider_date_openings WHERE provider_id=?',[$provider]);
    serviceCheck(!$availability->available($provider,0,$otherDate,'10:00','10:30'),
        'deleting date opening restores weekly schedule');
    // A one-off opening of another tenant must never enable this provider.
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',
        [$otherOrg,'Foreign provider']);
    $foreignProvider=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_date_openings(organization_id,provider_id,opening_date,start_time,end_time,capacity) VALUES(?,?,?,?,?,?)',
        [$otherOrg,$foreignProvider,$otherDate,'10:00','10:30',1]);
    serviceCheck(!$availability->available($provider,0,$otherDate,'10:00','10:30'),
        'cross-unit provider opening has no effect on another provider');
    // Dedicated operating hours and dated closures must limit the physical
    // resource independently of the provider's general schedule.
    $weekdayResource=((int)(new DateTimeImmutable($date))->format('w')+1)%7;
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'no resource schedule inherits unit hours');
    query('INSERT INTO resource_weekly_hours(organization_id,resource_id,weekday,start_time,end_time) VALUES(?,?,?,?,?)',[$org,$chair,$weekdayResource,'09:00','09:30']);
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'resource available inside its own work interval');
    serviceCheck(!$resources->available($chair,0,$date,'09:30','10:00'),'resource unavailable outside dedicated hours');
    query('INSERT INTO resource_absences(organization_id,resource_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?,?)',[$org,$chair,$date,'09:15','09:45','Maintenance']);
    serviceCheck(!$resources->available($chair,0,$date,'09:00','09:30'),'partial closure blocks overlap');
    query('DELETE FROM resource_absences WHERE resource_id=?',[$chair]);
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'resource becomes available after closure removal');
    $otherDate=(new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
    serviceCheck(!$resources->available($chair,0,$otherDate,'09:00','09:30'),'dedicated calendar blocks undefined weekdays');
    // A resource inheriting unit hours must not treat a dated opening as
    // unrestricted availability outside the explicitly opened windows.
    query('INSERT INTO resource_date_openings(organization_id,resource_id,opening_date,start_time,end_time,note) VALUES(?,?,?,?,?,?)',[$otherOrg,$foreignChair,$date,'10:00','10:30','Date-only schedule']);
    serviceCheck($resources->available($foreignChair,0,$date,'10:00','10:30'),'date-only window admits its full range');
    serviceCheck(!$resources->available($foreignChair,0,$date,'09:00','09:30'),'date-only window rejects unspecified interval');
    serviceCheck(!$resources->available($foreignChair,0,$date,'10:15','10:45'),'date-only opening rejects partial coverage');
    serviceCheck($resources->available($foreignChair,0,$otherDate,'09:00','09:30'),'other dates still inherit unit hours when no weekly rules');
    query('DELETE FROM resource_date_openings WHERE resource_id=?',[$foreignChair]);
    serviceCheck($resources->available($foreignChair,0,$date,'09:00','09:30'),'deleting sole date window restores inherited hours');
    // An extra opening is permitted only on its date and only for its
    // complete window. A resource closure takes precedence.
    query('INSERT INTO resource_date_openings(organization_id,resource_id,opening_date,start_time,end_time,note) VALUES(?,?,?,?,?,?)',[$org,$chair,$date,'10:00','11:00','Extra shift']);
    serviceCheck($resources->available($chair,0,$date,'10:00','10:30'),'date-specific opening extends resource hours');
    serviceCheck(!$resources->available($chair,0,$date,'09:45','10:15'),'disjoint windows cannot jointly cover interval');
    query('INSERT INTO resource_absences(organization_id,resource_id,absence_date,start_time,end_time,reason) VALUES(?,?,?,?,?,?)',[$org,$chair,$date,'10:15','10:45','Maintenance']);
    serviceCheck(!$resources->available($chair,0,$date,'10:00','10:30'),'absence overrides date-specific opening');
    query('DELETE FROM resource_absences WHERE resource_id=?',[$chair]);
    serviceCheck($resources->available($chair,0,$date,'10:00','10:30'),'removing closure restores dated opening');
    serviceCheck(!$resources->available($chair,0,$otherDate,'10:00','10:30'),'date opening cannot spill into next day');
    query('DELETE FROM resource_date_openings WHERE resource_id=?',[$chair]);
    serviceCheck(!$resources->available($chair,0,$date,'10:00','10:30'),'removed dated opening restores weekly restrictions');
    // Verify independent capacity when two confirmed reservations overlap.
    query('UPDATE bookable_resources SET capacity=2 WHERE id=?',[$chair]);
    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',[$org,$date,'09:15','09:30',2,0,100000]);
    $overlapSlot=(int)$pdo->lastInsertId();
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,resource_id) VALUES(?,?,?,?,?)',[$overlapSlot,$user,0,strtoupper(bin2hex(random_bytes(8))),$chair]);
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'capacity-two resource allows one more overlap');
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,resource_id) VALUES(?,?,?,?,?)',[$overlapSlot,$user,0,strtoupper(bin2hex(random_bytes(8))),$chair]);
    serviceCheck(!$resources->available($chair,0,$date,'09:00','09:30'),'capacity-two resource rejects a third overlap');
    query('DELETE FROM bookings WHERE slot_id=?',[$overlapSlot]);
    query('DELETE FROM slots WHERE id=?',[$overlapSlot]);
    query('UPDATE bookable_resources SET capacity=1 WHERE id=?',[$chair]);
    serviceCheck($resources->requiresResource($org,$service),'service requires linked resource');
    serviceCheck($resources->qualified($org,$service,$chair)!==null,'local service resource qualified');
    $wrongResource=false;
    try{$resources->qualified($org,$service,$foreignChair);}
    catch(RuntimeException $e){$wrongResource=$e->getCode()===409;}
    serviceCheck($wrongResource,'cross-unit resource rejected');
    $required=false;
    try{$resources->qualified($org,$service,null);}
    catch(RuntimeException $e){$required=$e->getCode()===422;}
    serviceCheck($required,'resource required for linked service');


    serviceCheck($bookings->requiresServiceSelection($org),'service selection is required');
    serviceCheck(!$bookings->requiresServiceSelection($otherOrg),'tenant without offerings uses legacy flow');
    $selected=$bookings->selectedService($service,$provider,$org);
    serviceCheck((int)$selected['fee_irr']===300000,'overridden provider fee');
    serviceCheck((int)$selected['duration_minutes']===30,'service duration');
    $wrongTenant=false;
    try{$bookings->selectedService($service,$provider,$otherOrg);}
    catch(RuntimeException $e){$wrongTenant=$e->getCode()===409;}
    serviceCheck($wrongTenant,'cross-tenant choice rejected');
    $missing=false;
    try{$bookings->selectedService(null,null,$org);}
    catch(RuntimeException $e){$missing=$e->getCode()===422;}
    serviceCheck($missing,'missing offering rejected');

    query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',[$org,$date,'09:00','09:30',2,1,100000]);
    $slot=(int)$pdo->lastInsertId();
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),'provider initially available');
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'empty chair available');
    $token=bin2hex(random_bytes(32));
    query("INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,service_id,provider_id,resource_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,expires_at) VALUES(?,?,?,?,?,?,?,?,'zarinpal',?,300000,100,300000,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",
        [$token,$org,$user,$slot,$service,$provider,$chair,$org,'test-only-encrypted-merchant']);
    $hold=(int)$pdo->lastInsertId();
    serviceCheck(!$availability->available($provider,0,$date,'09:00','09:30'),'unpaid hold consumes provider capacity');
    serviceCheck(!$resources->available($chair,0,$date,'09:00','09:30'),'hold consumes chair across providers');
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30',$hold),'own resource hold excluded');

    serviceCheck($availability->available($provider,0,$date,'09:00','09:30',$hold),'own hold excluded from confirmation check');
    query("UPDATE booking_payment_intents SET status='review',paid_at=UTC_TIMESTAMP() WHERE id=?",[$hold]);
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),'verified payment in review does not block provider capacity');
    serviceCheck($resources->available($chair,0,$date,'09:00','09:30'),'verified review releases chair capacity');
    query("UPDATE booking_payment_intents SET paid_at=NULL WHERE id=?",[$hold]);
    serviceCheck(!$availability->available($provider,0,$date,'09:00','09:30'),'unverified review still reserves provider capacity');
    serviceCheck(!$resources->available($chair,0,$date,'09:00','09:30'),'unverified review preserves chair hold');
    query("UPDATE booking_payment_intents SET status='failed' WHERE id=?",[$hold]);
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),'released hold restores capacity');

    // Exercise the post-verification reconciliation path independently of
    // the external bank HTTP call: the verified charge must be recorded,
    // and both slot and provider capacity must be released atomically.
    query("UPDATE booking_payment_intents SET status='verifying' WHERE id=?",[$hold]);
    query('UPDATE slots SET booked_count=2 WHERE id=?',[$slot]);
    $confirmation=new Queue\Service\PaymentConfirmationService(
        $db,$bookings,new Queue\Payment\ZarinpalGateway()
    );
    $reviewMethod=(new ReflectionClass($confirmation))->getMethod('recordVerifiedReview');
    $reviewMethod->invoke($confirmation,['id'=>$hold],'123456789',['id'=>$slot,'booked_count'=>2]);
    $verified=query('SELECT status,provider_reference,paid_at FROM booking_payment_intents WHERE id=?',[$hold])->fetch();
    serviceCheck($verified['status']==='review' && $verified['provider_reference']==='123456789' && $verified['paid_at']!==null,'verified review preserves bank proof');
    serviceCheck((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,'verified review releases its slot hold');
    serviceCheck((int)query('SELECT capacity_reserved FROM booking_payment_intents WHERE id=?',[$hold])->fetchColumn()===0,
        'verified review atomically clears ownership of its old slot hold');
    // A repeated review cannot use the shared booked_count (now occupied
    // by an unrelated booking) as false evidence of owning another hold.
    $reviewMethod->invoke($confirmation,['id'=>$hold],'123456789',['id'=>$slot,'booked_count'=>1]);
    serviceCheck((int)query('SELECT booked_count FROM slots WHERE id=?',[$slot])->fetchColumn()===1,
        'repeated verified review never releases a second customer reservation');
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),'verified review releases provider occupancy');


    // Legacy confirmed bookings may carry a provider_id but have no
    // booking_provider_assignments history. They must occupy capacity.
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,provider_id) VALUES(?,?,?,?,?)',
        [$slot,$user,0,strtoupper(bin2hex(random_bytes(8))),$provider]);
    $legacyBooking=(int)$pdo->lastInsertId();
    serviceCheck(!$availability->available($provider,0,$date,'09:00','09:30'),
        'legacy initial provider booking consumes specialist capacity');
    serviceCheck($availability->available($provider,$legacyBooking,$date,'09:00','09:30'),
        'own legacy initial provider allocation excluded from reassignment');
    serviceCheck(!$availability->available($provider,0,$date,'09:30','09:00'),
        'invalid reversed provider interval is rejected');
    query('DELETE FROM bookings WHERE id=?',[$legacyBooking]);
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),
        'deleting legacy allocation restores available specialist capacity');
    // Referral history supersedes the original provider_id; stale initial
    // records cannot permanently reserve the original specialist.
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,provider_id) VALUES(?,?,?,?,?)',
        [$slot,$user,0,strtoupper(bin2hex(random_bytes(8))),$provider]);
    $referredBooking=(int)$pdo->lastInsertId();
    query('INSERT INTO booking_provider_assignments(booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by) VALUES(?,?,?,?,?,?,?,?)',
        [$referredBooking,$foreignProvider,'Foreign provider','','','Test unit','Test company',$user]);
    serviceCheck($availability->available($provider,0,$date,'09:00','09:30'),
        'most recent assignment releases original provider capacity');
    query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$referredBooking]);
    query('DELETE FROM bookings WHERE id=?',[$referredBooking]);

    $ref=strtoupper(bin2hex(random_bytes(8)));
    $booking=$bookings->insert($slot,$user,300000,$ref,$service,$provider,$chair);
    $bookings->recordProviderAssignment($booking,$selected,$user,$org);
    $bookings->recordResourceAssignment($booking,$org,null,$chair,$user,'automatic');
    $resourceHistory=query('SELECT previous_resource_id,new_resource_id,changed_by,selection_method,reason FROM booking_resource_assignment_history WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetch();
    serviceCheck($resourceHistory && $resourceHistory['previous_resource_id']===null
        && (int)$resourceHistory['new_resource_id']===$chair
        && (int)$resourceHistory['changed_by']===$user
        && $resourceHistory['selection_method']==='automatic'
        && $resourceHistory['reason']===null,
        'automatic resource choice is recorded with its actor and method');
    $bookings->recordResourceAssignment($booking,$org,null,null,$user,'automatic');
    serviceCheck((int)query('SELECT COUNT(*) FROM booking_resource_assignment_history WHERE booking_id=?',[$booking])->fetchColumn()===1,
        'resource-free booking does not create a meaningless resource history row');
    $stored=query('SELECT fee_irr,service_id,provider_id,resource_id FROM bookings WHERE id=?',[$booking])->fetch();
    serviceCheck((int)$stored['fee_irr']===300000 && (int)$stored['service_id']===$service && (int)$stored['provider_id']===$provider && (int)$stored['resource_id']===$chair,'booking selection and fee persisted');
    serviceCheck(!$availability->available($provider,0,$date,'09:00','09:30'),'confirmed booking consumes provider capacity');
    serviceCheck(!$resources->available($chair,0,$date,'09:00','09:30'),'confirmed booking consumes chair');
    serviceCheck($resources->available($chair,$booking,$date,'09:00','09:30'),'same booking excludes its resource allocation');
    serviceCheck($availability->available($provider,$booking,$date,'09:00','09:30'),'own booking excluded when checking a referral');

    $options=$publicServiceOfferings->publicBookingOfferings($org,$date,[['start'=>'09:00','end'=>'09:30','remaining'=>1]],['mode'=>'free','percent'=>30]);
    serviceCheck(count($options)===0,'public page hides full provider');
    echo "Service/provider booking checks passed\n";
} finally {
    $pdo->rollBack();
}
