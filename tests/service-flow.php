<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function flowAssert(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
$suffix=bin2hex(random_bytes(6));
$pdo=db();
$org=0;
try {
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Service flow','flow-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    $users=[];
    foreach(['A','B','C'] as $name){
        query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix.$name,'0913'.substr($suffix,0,6).($name==='A'?'1':($name==='B'?'2':'3')),'Test',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider '.$suffix]);
    $provider=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,30,500000)',[$org,'Test service']);
    $service=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_services(provider_id,service_id,active) VALUES(?,?,1)',[$provider,$service]);
    $freeDate=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    $paidDate=(new DateTimeImmutable('+7 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach([$freeDate,$paidDate] as $date){
        $day=((int)(new DateTimeImmutable($date))->format('w')+1)%7;
        query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,1)',[$provider,$day,'09:00','10:00']);
    }
    $db=new Queue\Infrastructure\Database($pdo);
    $bookings=new Queue\Repository\BookingRepository($db);
    $availability=static fn(int $orgId,string $date):array=>[
        ['start'=>'09:00','end'=>'09:30','capacity'=>2,'remaining'=>2,'price_irr'=>0]
    ];
    $audit=static function(string $action,int $organization,array $data):void{};
    $bookingService=new Queue\Service\BookingService($db,$bookings,$availability,$audit);
    $reference=$bookingService->create(new Queue\Domain\BookingRequest($org,$users['A'],$freeDate,'09:00',$service,$provider));
    $booking=query('SELECT * FROM bookings WHERE reference_code=?',[$reference])->fetch();
    flowAssert((int)$booking['fee_irr']===500000 && (int)$booking['provider_id']===$provider,'free-policy booking snapshots service fee');
    flowAssert((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$booking['id']])->fetchColumn()===1,'initial provider assignment created');
    $duplicateBlocked=false;
    try{$bookingService->create(new Queue\Domain\BookingRequest($org,$users['B'],$freeDate,'09:00',$service,$provider));}
    catch(RuntimeException $e){$duplicateBlocked=$e->getCode()===409;}
    flowAssert($duplicateBlocked,'provider capacity prevents second confirmed booking');
    flowAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$booking['slot_id']])->fetchColumn()===1,'rejected booking does not leak slot capacity');

    // Manager reschedules the same specialist without losing the booking
    // snapshot or assignment. A conflicting provider booking must block it.
    query('INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,"manager")',[$users['A'],$org]);
    $_SESSION=['user_id'=>$users['A'],'last_activity'=>time(),'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$users['A']])->fetchColumn())];
    $mutation=new Queue\Service\BookingMutationService($db,$bookings,
        static fn(int $orgId,string $d):array=>[
            ['start'=>'09:00','end'=>'09:30','capacity'=>2,'remaining'=>1,'price_irr'=>0],
            ['start'=>'09:30','end'=>'10:00','capacity'=>2,'remaining'=>2,'price_irr'=>0],
            ['start'=>'10:00','end'=>'10:30','capacity'=>2,'remaining'=>2,'price_irr'=>0],
            ['start'=>'10:30','end'=>'11:00','capacity'=>2,'remaining'=>2,'price_irr'=>0]
        ],$audit
    );
    // An unlinked checkout hold for this customer/slot must block a move
    // even when the booking has no payment intent linked to booking_id yet.
    $moveHoldToken=bin2hex(random_bytes(32));
    query(
        "INSERT INTO booking_payment_intents
         (public_token,organization_id,customer_id,slot_id,service_id,provider_id,
          provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,
          capacity_reserved,status,expires_at)
         VALUES(?,?,?,?,?,?,?,'zarinpal','move-hold-fixture',500000,100,500000,1,'held',
                DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",
        [$moveHoldToken,$org,$users['A'],(int)$booking['slot_id'],$service,$provider,$org]
    );
    $holdMoveRejected=false;
    try{$mutation->change($org,(int)$booking['id'],'move',$freeDate,'09:30');}
    catch(RuntimeException $e){$holdMoveRejected=$e->getCode()===409;}
    flowAssert($holdMoveRejected,'unresolved pre-booking hold blocks moving the same customer booking');
    flowAssert((int)query('SELECT slot_id FROM bookings WHERE id=?',[$booking['id']])->fetchColumn()===(int)$booking['slot_id']
        && (int)query('SELECT COUNT(*) FROM booking_move_history WHERE booking_id=?',[$booking['id']])->fetchColumn()===0,
        'blocked move preserves booking slot and move history');
    query('DELETE FROM booking_payment_intents WHERE public_token=?',[$moveHoldToken]);

    // Invalid interval reported by a stale caller must be rejected before
    // touching the booking, slot counters or assignment.
    $invalidMutation=new Queue\Service\BookingMutationService($db,$bookings,
        static fn(int $orgId,string $d):array=>[
            ['start'=>'09:30','end'=>'09:15','capacity'=>2,'remaining'=>2,'price_irr'=>0]
        ],$audit
    );
    $invalidRejected=false;
    try{$invalidMutation->change($org,(int)$booking['id'],'move',$freeDate,'09:30');}
    catch(RuntimeException $e){$invalidRejected=$e->getCode()===409;}
    flowAssert($invalidRejected,'reject stale invalid destination interval');
    flowAssert((int)query('SELECT slot_id FROM bookings WHERE id=?',[$booking['id']])->fetchColumn()===(int)$booking['slot_id'],'invalid interval preserves booking slot');
    flowAssert((int)query('SELECT COUNT(*) FROM booking_move_history WHERE booking_id=?',[$booking['id']])->fetchColumn()===0,'invalid interval creates no move history');
    $mutation->change($org,(int)$booking['id'],'move',$freeDate,'09:30');
    $moved=query('SELECT b.slot_id,b.fee_irr,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=?',[$booking['id']])->fetch();
    flowAssert($moved['start_time']==='09:30:00' && (int)$moved['fee_irr']===500000,'same-provider reschedule preserves fee');
    flowAssert((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$booking['id']])->fetchColumn()===1,'same provider stays assigned');
    flowAssert((int)query('SELECT COUNT(*) FROM booking_move_history WHERE booking_id=?',[$booking['id']])->fetchColumn()===1,'move history written');
    flowAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$booking['slot_id']])->fetchColumn()===0,'old slot capacity released');

    // Rescheduling automatically replaces an unavailable physical resource.
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,30,0)',[$org,'Resource move service']);
    $resourceService=(int)$pdo->lastInsertId();
    $resourceIds=[];
    $resourceDate=(new DateTimeImmutable('+9 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['Move resource A','Move resource B'] as $resourceName) {
        query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,\'room\',1)',[$org,$resourceName]);
        $resourceIds[]=(int)$pdo->lastInsertId();
        query('INSERT INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',[$org,$resourceIds[count($resourceIds)-1],$resourceService]);
    }
    $resourceRequest=new Queue\Domain\BookingRequest($org,$users['A'],$resourceDate,'09:00');
    $resourceSlot=$bookings->slot($resourceRequest,['end'=>'09:30','capacity'=>2,'price_irr'=>0]);
    flowAssert($bookings->reserveCapacity($resourceSlot),'resource move source slot reserved');
    $resourceBooking=$bookings->insert($resourceSlot,$users['A'],0,strtoupper(bin2hex(random_bytes(8))),$resourceService,null,$resourceIds[0]);
    $blockerRequest=new Queue\Domain\BookingRequest($org,$users['B'],$resourceDate,'10:00');
    $blockerSlot=$bookings->slot($blockerRequest,['end'=>'10:30','capacity'=>2,'price_irr'=>0]);
    flowAssert($bookings->reserveCapacity($blockerSlot),'resource move blocker slot reserved');
    $resourceBlocker=$bookings->insert($blockerSlot,$users['C'],0,strtoupper(bin2hex(random_bytes(8))),$resourceService,null,$resourceIds[0]);
    $resourceAvailability=new Queue\Repository\ResourceAvailabilityRepository($db);
    flowAssert((int)query('SELECT resource_id FROM bookings WHERE id=?',[$resourceBlocker])->fetchColumn()===$resourceIds[0],
        'resource blocker retains the original resource');
    $resourceOverlap=(int)query("SELECT COUNT(*) FROM bookings b JOIN slots s ON s.id=b.slot_id
        WHERE b.resource_id=? AND b.id<>? AND b.status='confirmed'
          AND s.slot_date=? AND s.start_time<? AND s.end_time>?",
        [$resourceIds[0],$resourceBooking,$resourceDate,'10:30','10:00'])->fetchColumn();
    flowAssert($resourceOverlap===1,'resource blocker overlaps the destination interval');
    flowAssert(!$resourceAvailability->available($resourceIds[0],$resourceBooking,$resourceDate,'10:00','10:30'),
        'occupied resource is excluded from automatic destination choices');
    flowAssert($resourceAvailability->available($resourceIds[1],$resourceBooking,$resourceDate,'10:00','10:30'),
        'free alternative resource remains eligible');
    $mutation->change($org,$resourceBooking,'move',$resourceDate,'10:00');
    $resourceMove=query('SELECT b.resource_id,s.start_time FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=?',[$resourceBooking])->fetch();
    flowAssert((int)$resourceMove['resource_id']===$resourceIds[1] && $resourceMove['start_time']==='10:00:00',
        'reschedule automatically selects another qualified resource when the previous resource is occupied');
    $resourceHistory=query('SELECT previous_resource_id,new_resource_id,selection_method,reason,changed_by
        FROM booking_resource_assignment_history WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$resourceBooking])->fetch();
    flowAssert((int)$resourceHistory['previous_resource_id']===$resourceIds[0]
        && (int)$resourceHistory['new_resource_id']===$resourceIds[1]
        && $resourceHistory['selection_method']==='automatic'
        && $resourceHistory['reason']!==null
        && (int)$resourceHistory['changed_by']===$users['A'],
        'automatic resource replacement records before/after, method, reason and manager');
    flowAssert((int)query('SELECT resource_id FROM bookings WHERE id=?',[$resourceBlocker])->fetchColumn()===$resourceIds[0],
        'automatic resource replacement does not alter the conflicting booking');

    // A legacy booking with a provider snapshot but no assignment history
    // must remain movable without dropping its provider.
    $freeWeekday=((int)(new DateTimeImmutable($freeDate))->format('w')+1)%7;
    query('UPDATE provider_weekly_hours SET end_time=? WHERE provider_id=? AND weekday=? AND start_time=? AND end_time=?',
        ['11:00',$provider,$freeWeekday,'09:00','10:00']);
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,service_id,provider_id) VALUES(?,?,?,?,?,?)',
        [$booking['slot_id'],$users['B'],500000,strtoupper(bin2hex(random_bytes(8))),$service,$provider]);
    $legacyBooking=(int)$pdo->lastInsertId();
    query('UPDATE slots SET booked_count=booked_count+1 WHERE id=?',[$booking['slot_id']]);
    flowAssert((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$legacyBooking])->fetchColumn()===0,
        'legacy move fixture has only the original provider snapshot');
    $mutation->change($org,$legacyBooking,'move',$freeDate,'10:30');
    $legacyMove=query('SELECT b.provider_id,b.slot_id,s.start_time,h.provider_id AS moved_provider
        FROM bookings b JOIN slots s ON s.id=b.slot_id
        JOIN booking_move_history h ON h.booking_id=b.id
        WHERE b.id=? ORDER BY h.id DESC LIMIT 1',[$legacyBooking])->fetch();
    flowAssert((int)$legacyMove['provider_id']===$provider && (int)$legacyMove['moved_provider']===$provider
        && $legacyMove['start_time']==='10:30:00',
        'legacy move preserves the provider snapshot and records that provider in move history');
    flowAssert((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$legacyBooking])->fetchColumn()===0,
        'moving a legacy booking does not fabricate assignment history');
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',
        [$booking['slot_id'],$users['B'],strtoupper(bin2hex(random_bytes(8)))]);
    $blocker=(int)$pdo->lastInsertId();
    $bookings->recordProviderAssignment($blocker,$bookings->selectedService($service,$provider,$org),$users['B'],$org);
    query('UPDATE slots SET booked_count=1 WHERE id=?',[$booking['slot_id']]);
    $blockedMove=false;
    try{$mutation->change($org,(int)$booking['id'],'move',$freeDate,'09:00');}
    catch(RuntimeException $e){$blockedMove=$e->getCode()===409;}
    flowAssert($blockedMove,'reschedule rejects provider collision');
    query('DELETE FROM booking_provider_assignments WHERE booking_id=?',[$blocker]);
    query('DELETE FROM bookings WHERE id=?',[$blocker]);
    query('UPDATE slots SET booked_count=0 WHERE id=?',[$booking['slot_id']]);

    // Provider fallback is consent-gated and cannot silently change the tariff.
    $fallbackDate=(new DateTimeImmutable('+11 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    $fallbackWeekday=((int)(new DateTimeImmutable($fallbackDate))->format('w')+1)%7;
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,1)',
        [$provider,$fallbackWeekday,'09:00','11:00']);
    $cheaperProvider=null;
    $sameFeeProvider=null;
    foreach([['Fallback cheaper',400000],['Fallback same fee',500000]] as [$providerName,$fee]){
        query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,$providerName.' '.$suffix]);
        $candidate=(int)$pdo->lastInsertId();
        query('INSERT INTO provider_services(provider_id,service_id,active,fee_override_irr) VALUES(?,?,1,?)',[$candidate,$service,$fee]);
        query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,1)',
            [$candidate,$fallbackWeekday,'09:00','11:00']);
        if($fee===400000)$cheaperProvider=$candidate; else $sameFeeProvider=$candidate;
    }
    $fallbackSourceSlot=$bookings->slot(new \Queue\Domain\BookingRequest($org,$users['B'],$fallbackDate,'09:00'),
        ['end'=>'09:30','capacity'=>2,'price_irr'=>0]);
    flowAssert($bookings->reserveCapacity($fallbackSourceSlot),'provider fallback source slot reserved');
    $fallbackBooking=$bookings->insert($fallbackSourceSlot,$users['B'],500000,
        strtoupper(bin2hex(random_bytes(8))),$service,$provider);
    $bookings->recordProviderAssignment($fallbackBooking,$bookings->selectedService($service,$provider,$org),$users['A'],$org);
    $fallbackBlockerSlot=$bookings->slot(new \Queue\Domain\BookingRequest($org,$users['C'],$fallbackDate,'10:00'),
        ['end'=>'10:30','capacity'=>2,'price_irr'=>0]);
    flowAssert($bookings->reserveCapacity($fallbackBlockerSlot),'provider fallback blocker slot reserved');
    $fallbackBlocker=$bookings->insert($fallbackBlockerSlot,$users['C'],500000,
        strtoupper(bin2hex(random_bytes(8))),$service,$provider);
    $bookings->recordProviderAssignment($fallbackBlocker,$bookings->selectedService($service,$provider,$org),$users['A'],$org);
    $consentRequired=false;
    try{$mutation->change($org,$fallbackBooking,'move',$fallbackDate,'10:00');}
    catch(RuntimeException $e){$consentRequired=$e->getCode()===409;}
    flowAssert($consentRequired
        && (int)query('SELECT slot_id FROM bookings WHERE id=?',[$fallbackBooking])->fetchColumn()===$fallbackSourceSlot
        && (int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=?',[$fallbackBooking])->fetchColumn()===1,
        'provider fallback is blocked without customer consent and leaves booking unchanged');
    $mutation->change($org,$fallbackBooking,'move',$fallbackDate,'10:00',null,true);
    $fallbackAssignment=query('SELECT provider_id,previous_provider_id,reason,customer_consent_recorded
        FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$fallbackBooking])->fetch();
    $fallbackMove=query('SELECT provider_id FROM booking_move_history WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$fallbackBooking])->fetchColumn();
    flowAssert((int)$fallbackAssignment['provider_id']===$sameFeeProvider
        && (int)$fallbackAssignment['previous_provider_id']===$provider
        && $fallbackAssignment['reason']!==null
        && (int)$fallbackAssignment['customer_consent_recorded']===1
        && (int)$fallbackMove===$sameFeeProvider,
        'consented provider fallback selects a free same-tariff provider and records immutable assignment history');
    flowAssert($cheaperProvider!==$sameFeeProvider,'fallback fixture distinguishes lower and unchanged tariff candidates');

    // Manager cancellation must use the existing appointment's date/time,
    // even when the caller provides no destination values.
    $cancelSlot=(int)$booking['slot_id'];
    $cancelReference=strtoupper(bin2hex(random_bytes(8)));
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,0,?)',[$cancelSlot,$users['B'],$cancelReference]);
    $toCancel=(int)$pdo->lastInsertId();
    query('UPDATE slots SET booked_count=booked_count+1 WHERE id=?',[$cancelSlot]);
    $cancelHoldToken=bin2hex(random_bytes(32));
    query(
        "INSERT INTO booking_payment_intents
         (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,
          merchant_snapshot,total_irr,deposit_percent,payable_irr,capacity_reserved,status,expires_at)
         VALUES(?,?,?,?,?,'zarinpal','cancel-hold-fixture',10000,100,10000,1,'held',
                DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",
        [$cancelHoldToken,$org,$users['B'],$cancelSlot,$org]
    );
    $holdCancelRejected=false;
    try{$mutation->change($org,$toCancel,'cancel');}
    catch(RuntimeException $e){$holdCancelRejected=$e->getCode()===409;}
    flowAssert($holdCancelRejected
        && query('SELECT status FROM bookings WHERE id=?',[$toCancel])->fetchColumn()==='confirmed'
        && (int)query('SELECT booked_count FROM slots WHERE id=?',[$cancelSlot])->fetchColumn()===1,
        'unresolved pre-booking hold blocks cancellation without releasing capacity');
    query('DELETE FROM booking_payment_intents WHERE public_token=?',[$cancelHoldToken]);

    // Queue an obsolete creation notice before cancellation, and verify that
    // the cancellation invalidates it without deleting delivery history.
    query('INSERT INTO booking_sms_outbox(booking_id,mobile,message,event_type,next_attempt_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$toCancel,'09120000000','Old confirmed appointment','created']);
    $obsoleteNotice=(int)$pdo->lastInsertId();
    $mutation->change($org,$toCancel,'cancel');
    flowAssert(query('SELECT superseded_at FROM booking_sms_outbox WHERE id=?',[$obsoleteNotice])->fetchColumn()!==null,'cancellation supersedes stale creation SMS');
    $cancelMessage=query("SELECT message FROM booking_sms_outbox WHERE booking_id=? AND event_type='cancel' ORDER BY id DESC LIMIT 1",[$toCancel])->fetchColumn();
    flowAssert(is_string($cancelMessage) && str_contains($cancelMessage,$cancelReference),'manager cancellation enqueues notification for original appointment');
    flowAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$cancelSlot])->fetchColumn()===0,'cancellation releases original slot capacity');
    // Verified-payment rescheduling preserves the bank proof and financial
    // snapshot; never reassign the payment intent to the new slot.
    $paidMoveReference=strtoupper(bin2hex(random_bytes(8)));
    query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code,service_id,provider_id) VALUES(?,?,?,?,?,?)',
        [$cancelSlot,$users['B'],500000,$paidMoveReference,$service,$provider]);
    $paidBooking=(int)$pdo->lastInsertId();
    $paidChoice=$bookings->selectedService($service,$provider,$org);
    $bookings->recordProviderAssignment($paidBooking,$paidChoice,$users['B'],$org);
    query('UPDATE slots SET booked_count=booked_count+1 WHERE id=?',[$cancelSlot]);
    query("INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,service_id,provider_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,status,booking_id,paid_at,provider_reference,expires_at) VALUES(?,?,?,?,?,?,?,'zarinpal',?,500000,100,500000,'paid',?,UTC_TIMESTAMP(),?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$org,$users['B'],$cancelSlot,$service,$provider,$org,'test-snapshot',$paidBooking,'verified-test-ref']);
    $paidIntent=(int)$pdo->lastInsertId();
    // Two verified installments (250k + 250k) belong to the same booking.
    // The historical original slot is immutable even after the time move.
    query('UPDATE booking_payment_intents SET payable_irr=250000,deposit_percent=50 WHERE id=?',[$paidIntent]);
    query("INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,service_id,provider_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,status,booking_id,paid_at,provider_reference,expires_at) VALUES(?,?,?,?,?,?,?,'zarinpal',?,500000,50,250000,'paid',?,UTC_TIMESTAMP(),?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
        [bin2hex(random_bytes(32)),$org,$users['B'],$cancelSlot,$service,$provider,$org,'test-snapshot',$paidBooking,'verified-installment-2']);
    $paidIntent2=(int)$pdo->lastInsertId();
    // The existing confirmed booking already occupies 09:30. A paid
    // booking must not bypass provider capacity just because it is paid.
    $paidConflict=false;
    try{$mutation->change($org,$paidBooking,'move',$freeDate,'09:30');}
    catch(RuntimeException $e){$paidConflict=$e->getCode()===409;}
    flowAssert($paidConflict,'paid move rejects occupied provider interval');
    flowAssert((int)query('SELECT slot_id FROM bookings WHERE id=?',[$paidBooking])->fetchColumn()===$cancelSlot,
        'failed paid move preserves original slot');
    // Both 09:00 and 09:30 are occupied: the paid booking is at 09:00
    // and the original confirmed booking is at 09:30. Open a third
    // non-overlapping interval in this fixture instead of weakening the
    // provider capacity check or fabricating an impossible move.
    query('UPDATE provider_weekly_hours SET end_time=? WHERE provider_id=? AND start_time=? AND end_time=?',
        ['10:30',$provider,'09:00','10:00']);
    $paidMoveAvailability=new Queue\Service\BookingMutationService($db,$bookings,
        static fn(int $orgId,string $d):array=>[
            ['start'=>'09:00','end'=>'09:30','capacity'=>2,'remaining'=>1,'price_irr'=>0],
            ['start'=>'09:30','end'=>'10:00','capacity'=>2,'remaining'=>1,'price_irr'=>0],
            ['start'=>'10:00','end'=>'10:30','capacity'=>2,'remaining'=>2,'price_irr'=>0]
        ],$audit
    );
    $paidMoveAvailability->change($org,$paidBooking,'move',$freeDate,'10:00');
    $paidMoved=query('SELECT slot_id,fee_irr FROM bookings WHERE id=?',[$paidBooking])->fetch();
    $bankProof=query('SELECT status,booking_id,slot_id,total_irr,payable_irr,provider_reference FROM booking_payment_intents WHERE id=?',[$paidIntent])->fetch();
    flowAssert((int)$paidMoved['slot_id']!==$cancelSlot && (int)$paidMoved['fee_irr']===500000,'paid booking can move at unchanged fee');
    flowAssert($bankProof['status']==='paid' && (int)$bankProof['booking_id']===$paidBooking &&
        (int)$bankProof['slot_id']===$cancelSlot && (int)$bankProof['total_irr']===500000 &&
        $bankProof['provider_reference']==='verified-test-ref','verified payment record stays immutable after move');
    flowAssert((int)query("SELECT COUNT(*) FROM booking_payment_intents WHERE booking_id=? AND status='paid' AND slot_id=? AND payable_irr=250000",[$paidBooking,$cancelSlot])->fetchColumn()===2,
        'two paid installments and their original bank slot remain unchanged after move');
    // A refund on either installment must block another move without
    // changing capacity or the existing bank proofs.
    query('INSERT INTO booking_payment_refunds(payment_id,amount_irr,external_reference,reason) VALUES(?,?,?,?)',
        [$paidIntent2,10000,'mutation-refund-'.bin2hex(random_bytes(6)),'financial reconciliation pending']);
    $refundMoveRejected=false;
    try{$paidMoveAvailability->change($org,$paidBooking,'move',$freeDate,'10:00');}
    catch(RuntimeException $e){$refundMoveRejected=$e->getCode()===409;}
    flowAssert($refundMoveRejected,'refund blocks implicit paid booking move');
    query('DELETE FROM booking_payment_refunds WHERE payment_id=?',[$paidIntent2]);
    // Cancelling a paid booking records one pending obligation per verified
    // installment, without marking any external refund as completed.
    $mutation->change($org,$paidBooking,'cancel');
    $refundObligations=query(
        'SELECT payment_id,amount_irr,status,external_reference,proof_reference,paid_at
         FROM booking_refund_obligations WHERE booking_id=? ORDER BY payment_id',
        [$paidBooking]
    )->fetchAll();
    flowAssert(count($refundObligations)===2,'cancellation creates an obligation for each paid installment');
    flowAssert(array_sum(array_map(static fn(array $row):int=>(int)$row['amount_irr'],$refundObligations))===500000,
        'cancellation obligations cover the verified amount not already refunded');
    foreach($refundObligations as $obligation){
        flowAssert($obligation['status']==='awaiting_bank_details' &&
            $obligation['external_reference']===null && $obligation['proof_reference']===null &&
            $obligation['paid_at']===null,
            'refund obligation remains pending until external transfer evidence is recorded');
    }
    query('UPDATE service_types SET fee_irr=700000 WHERE id=?',[$service]);
    flowAssert((int)query('SELECT fee_irr FROM bookings WHERE id=?',[$booking['id']])->fetchColumn()===500000,'past booking keeps original fee');

    $holds=new Queue\Service\PaymentHoldService(
        $db,$bookings,new Queue\Repository\PaymentIntentRepository($db),
        $availability,
        static fn(int $orgId):array=>['mode'=>'deposit','percent'=>40],
        static fn(int $orgId,string $kind):array=>['provider'=>'zarinpal','owner'=>$orgId,'secret'=>'test-merchant-value-not-a-live-key']
    );
    $token=$holds->hold(new Queue\Domain\BookingRequest($org,$users['A'],$paidDate,'09:00',$service,$provider));
    $intent=query('SELECT * FROM booking_payment_intents WHERE public_token=?',[$token])->fetch();
    flowAssert((int)$intent['total_irr']===700000 && (int)$intent['payable_irr']===280000,'payment hold snapshots service total and deposit');
    flowAssert((int)$intent['service_id']===$service && (int)$intent['provider_id']===$provider,'payment hold keeps service and provider');
    flowAssert((int)$intent['capacity_reserved']===1,
        'the initial payment hold explicitly owns the booked slot position');
    $holdBlocked=false;
    try{$holds->hold(new Queue\Domain\BookingRequest($org,$users['B'],$paidDate,'09:00',$service,$provider));}
    catch(RuntimeException $e){$holdBlocked=$e->getCode()===409;}
    flowAssert($holdBlocked,'provider capacity blocks overlapping second payment hold');
    flowAssert((int)query('SELECT booked_count FROM slots WHERE id=?',[$intent['slot_id']])->fetchColumn()===1,'failed hold does not leak slot capacity');
    echo "Service booking and hold integration checks passed\n";
} finally {
    if($org){
        query('DELETE o FROM booking_refund_obligations o JOIN booking_payment_intents p ON p.id=o.payment_id WHERE p.organization_id=?',[$org]);
        query('DELETE r FROM booking_payment_refunds r JOIN booking_payment_intents p ON p.id=r.payment_id WHERE p.organization_id=?',[$org]);
        query('DELETE FROM booking_payment_intents WHERE organization_id=?',[$org]);
        query('DELETE n FROM booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org]);
        query('DELETE r FROM booking_reminders r JOIN bookings b ON b.id=r.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org]);
        query('DELETE h FROM booking_move_history h JOIN bookings b ON b.id=h.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org]);
        query('DELETE FROM booking_resource_assignment_history WHERE organization_id=?',[$org]);
        query('DELETE FROM resource_services WHERE organization_id=?',[$org]);
        query('DELETE a FROM booking_provider_assignments a JOIN bookings b ON b.id=a.booking_id JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org]);
        query('DELETE b FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org]);
        query('DELETE FROM slots WHERE organization_id=?',[$org]);
        query('DELETE FROM provider_services WHERE provider_id IN (SELECT id FROM service_providers WHERE organization_id=?)',[$org]);
        query('DELETE FROM provider_weekly_hours WHERE provider_id IN (SELECT id FROM service_providers WHERE organization_id=?)',[$org]);
        query('DELETE FROM bookable_resources WHERE organization_id=?',[$org]);
        query('DELETE FROM service_types WHERE organization_id=?',[$org]);
        query('DELETE FROM service_providers WHERE organization_id=?',[$org]);
        query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
        foreach($users??[] as $id)query('DELETE FROM users WHERE id=?',[$id]);
    }
}
