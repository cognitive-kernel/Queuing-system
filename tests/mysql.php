<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';
function verify(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
db()->beginTransaction();
try {
 $suffix=bin2hex(random_bytes(6));
 query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Test A','a-'.$suffix]);$a=(int)db()->lastInsertId();
 query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)',[$a,'Child','child-'.$suffix]);$child=(int)db()->lastInsertId();
 query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Test B','b-'.$suffix]);$b=(int)db()->lastInsertId();
 query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',[$suffix,'Test','Manager',password_hash('test-password-only',PASSWORD_DEFAULT)]);$u=(int)db()->lastInsertId();
 query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$u,$a]);
 $_SESSION=['user_id'=>$u,'last_activity'=>time()];
 verify(!canManage($a),'legacy session rejected');
 $_SESSION=['user_id'=>$u,'last_activity'=>time(),'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$u])->fetchColumn())];
 verify(canManage($a)&&canManage($child)&&!canManage($b),'tenant isolation');
 // Specialty names belong to each unit, and links cannot cross tenants.
 query('INSERT INTO provider_specialties(organization_id,name) VALUES(?,?)',[$child,'کاشت ناخن']);
 $nails=(int)db()->lastInsertId();
 query('INSERT INTO provider_specialties(organization_id,name) VALUES(?,?)',[$b,'کاشت ناخن']);
 $unrelated=(int)db()->lastInsertId();
 query('INSERT INTO service_providers(organization_id,full_name,job_title) VALUES(?,?,?)',[$child,'خانم Y','کاشت ناخن']);
 $specialist=(int)db()->lastInsertId();
 query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$child,$specialist,$nails]);
 verify((int)query('SELECT COUNT(*) FROM provider_specialty_assignments WHERE organization_id=? AND provider_id=? AND specialty_id=?',[$child,$specialist,$nails])->fetchColumn()===1,'specialty assigned to specialist inside unit');
 $crossTenantRejected=false;
 try {
     query('INSERT INTO provider_specialty_assignments(organization_id,provider_id,specialty_id) VALUES(?,?,?)',[$child,$specialist,$unrelated]);
 } catch(PDOException $exception) {
     $crossTenantRejected=true;
 }
 verify($crossTenantRejected,'specialty in other business cannot be linked');

 // Validity of a parent organization is measured in Tehran, even when the
 // PHP host uses a timezone on the other side of midnight.
 $tehranToday=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
 query('UPDATE organizations SET valid_from=?,valid_until=? WHERE id=?',[$tehranToday,$tehranToday,$a]);
 $bookingRepository=new Queue\Repository\BookingRepository(new Queue\Infrastructure\Database(db()));
 $originalTimezone=date_default_timezone_get();
 date_default_timezone_set('Pacific/Honolulu');
 try {
     verify($bookingRepository->lockOrganization($child),'booking validity follows Tehran date regardless of host timezone');
 } finally {
     date_default_timezone_set($originalTimezone);
 }
 query('UPDATE organizations SET valid_from=NULL,valid_until=? WHERE id=?',[(new DateTimeImmutable($tehranToday))->modify('-1 day')->format('Y-m-d'),$a]);
 verify(!$bookingRepository->lockOrganization($child),'expired parent blocks new booking');
 query('UPDATE organizations SET valid_from=NULL,valid_until=NULL WHERE id=?',[$a]);
 $bucket='test-'.$suffix;
 rateLimit($bucket,2,60,'same-subject');
 rateLimit($bucket,2,60,'same-subject');
 $blocked=false;
 try {rateLimit($bucket,2,60,'same-subject');} catch(RuntimeException $e){if($e->getCode()!==429)throw $e;$blocked=true;}
 verify($blocked,'rate limit rejects third request');
 rateLimit($bucket,2,60,'different-subject');
 $date=date('Y-m-d',strtotime('+2 days'));
 query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?)',[$child,weekday($date),'09:00','10:00',30,2,10000]);
 $slots=availableSlots($child,$date);
 verify(count($slots)===2&&$slots[0]['remaining']===2&&$slots[0]['price_irr']===10000,'weekly schedule');
 query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,price_irr,booked_count) VALUES(?,?,?,?,?,?,?)',[$child,$date,'09:00','09:30',2,10000,2]);
 verify(availableSlots($child,$date)[0]['remaining']===0,'full slot');
 query('INSERT INTO date_overrides(organization_id,work_date,is_closed) VALUES(?,?,1)',[$child,$date]);
 verify(availableSlots($child,$date)===[],'holiday override');
 query('UPDATE organizations SET is_active=0 WHERE id=?',[$a]);
 verify(availableSlots($child,date('Y-m-d',strtotime('+9 days')))===[],'inactive parent');

 verify((int)query(
     "SELECT COUNT(*) FROM information_schema.columns
      WHERE table_schema=DATABASE() AND table_name='booking_cross_unit_transfer_history'
        AND column_name IN (
          'transfer_reference','source_organization_id','destination_organization_id',
          'source_slot_id','destination_slot_id','source_fee_irr','destination_fee_irr',
          'tariff_difference_irr','verified_paid_irr','top_up_required_irr',
          'refund_required_irr','service_match_method','provider_selection_method',
          'resource_selection_method','changed_by'
        )"
 )->fetchColumn()===15,'cross-unit transfer migration records operational and financial snapshots');


 // Commit the isolated setup transaction before exercising services that own transactions.
 db()->commit();
 $transferDb=new \Queue\Infrastructure\Database(db());
 $transferDb->connection()->exec('DROP TABLE booking_cross_unit_transfer_history');
 $transferMigration=file_get_contents(dirname(__DIR__).'/database/migrations/060_cross_unit_booking_transfer_history.sql');
 if(!is_string($transferMigration)||$transferMigration==='')throw new RuntimeException('cross-unit transfer migration file is missing');
 $transferDb->connection()->exec($transferMigration);
 $consentMigration=file_get_contents(dirname(__DIR__).'/database/migrations/076_cross_unit_transfer_customer_consent.sql');
 if(!is_string($consentMigration)||$consentMigration==='')throw new RuntimeException('cross-unit customer consent migration file is missing');
 $transferDb->connection()->exec($consentMigration);
 verify((int)query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='booking_cross_unit_transfer_history' AND column_name='customer_consent_recorded'")->fetchColumn()===1,'versioned cross-unit transfer consent migration applies cleanly');
 $transferDb->connection()->exec('DROP TABLE booking_resource_assignment_history');
 $resourceMigration=file_get_contents(dirname(__DIR__).'/database/migrations/061_booking_resource_assignment_history.sql');
 if(!is_string($resourceMigration)||$resourceMigration==='')throw new RuntimeException('resource assignment migration file is missing');
 $transferDb->connection()->exec($resourceMigration);
 verify((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='booking_resource_assignment_history'")->fetchColumn()===1,'versioned resource assignment history migration applies cleanly');
 verify((int)query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='booking_resource_assignment_history' AND column_name IN ('organization_id','booking_id','previous_resource_id','new_resource_id','changed_by','selection_method','changed_at')")->fetchColumn()===7,'resource assignment history stores tenant, before/after and actor evidence');

 // Exercise a complete cross-unit transfer with both tariff directions.
 query('UPDATE organizations SET is_active=1 WHERE id=?',[$a]);
 query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$u,$b]);
 $transferDate=date('Y-m-d',strtotime('+3 days'));
 $transferWeekday=weekday($transferDate);
 query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?)',[$b,$transferWeekday,'09:00','11:00',30,2,12000]);
 query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',[$child,'Transfer source','TRANSFER-TEST',30,10000]);
 $sourceService=(int)db()->lastInsertId();
 query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',[$b,'Transfer destination','TRANSFER-TEST',30,12000]);
 $destinationService=(int)db()->lastInsertId();
 query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$child,'Source provider','Specialist','Source']);
 $sourceProvider=(int)db()->lastInsertId();
 query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$b,'Destination provider','Specialist','Destination']);
 $destinationProvider=(int)db()->lastInsertId();
 query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr) VALUES(?,?,?)',[$sourceProvider,$sourceService,10000]);
 query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr) VALUES(?,?,?)',[$destinationProvider,$destinationService,12000]);
 query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$destinationProvider,$transferWeekday,'09:00','11:00',1]);
 query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',[$b,'Manual destination provider','Specialist','Destination']);
 $manualDestinationProvider=(int)db()->lastInsertId();
 query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr) VALUES(?,?,?)',[$manualDestinationProvider,$destinationService,13000]);
 query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$manualDestinationProvider,$transferWeekday,'09:00','11:00',1]);
 query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?)',[$child,$transferWeekday,'09:00','11:00',30,2,10000]);
 query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,?)',[$sourceProvider,$transferWeekday,'09:00','11:00',1]);
 $sourceSlotIds=[];
 $bookingIds=[];
 $paymentIds=[];
 foreach([10000,15000,10000,10000] as $index=>$sourceFee){
     $sourceStart=['08:00','08:30','09:00','09:30'][$index];
     $sourceEnd=['08:30','09:00','09:30','10:00'][$index];
     query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',[$child,$transferDate,$sourceStart,$sourceEnd,1,1,$sourceFee]);
     $sourceSlot=(int)db()->lastInsertId();
     $sourceSlotIds[]=$sourceSlot;
     $reference=strtoupper(bin2hex(random_bytes(8)));
     query('INSERT INTO bookings(slot_id,customer_id,fee_irr,service_id,provider_id,reference_code) VALUES(?,?,?,?,?,?)',[$sourceSlot,$u,$sourceFee,$sourceService,$sourceProvider,$reference]);
     $booking=(int)db()->lastInsertId();
     $bookingIds[]=$booking;
     $token=bin2hex(random_bytes(32));
     $paidAmount=$index===2?5000:$sourceFee;
     $bankReference='transfer-bank-'.$index;
     query(
         "INSERT INTO booking_payment_intents
          (public_token,organization_id,customer_id,slot_id,booking_id,provider_owner_id,
           provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,status,
           capacity_reserved,expires_at,provider_reference,paid_at)
          VALUES(?,?,?,?,?,?,'zarinpal','test-snapshot',?,100,?,'paid',0,
                 DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),?,UTC_TIMESTAMP())",
         [$token,$child,$u,$sourceSlot,$booking,$child,$paidAmount,$paidAmount,$bankReference]
     );
     $paymentIds[]=(int)db()->lastInsertId();
 }
 $transferService=new \Queue\Service\CrossUnitBookingTransferService(
     $transferDb,
     static fn(int $organization,string $day):array=>availableSlots($organization,$day,$transferDb),
     static function(string $action,int $organization,array $payload):void {}
 );
 $availableDestinationSlots=availableSlots($b,$transferDate,$transferDb);
 verify(count($availableDestinationSlots)>0,'destination unit exposes scheduled slots to the shared availability service');
 $firstDestinationSlot=$availableDestinationSlots[0];
 verify((new \Queue\Repository\ProviderAvailabilityRepository($transferDb))->available(
     $destinationProvider,0,$transferDate,$firstDestinationSlot['start'],$firstDestinationSlot['end']
 ),'destination provider schedule exposes at least one free slot');
 try {
     $transferService->transfer($child,$bookingIds[0],$b);
     throw new RuntimeException('Cross-unit transfer must reject missing customer consent');
 } catch (Throwable $error) {
     verify($error->getCode()===422,'cross-unit transfer requires explicit recorded customer consent');
 }
 verify((int)query('SELECT s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=?',[$bookingIds[0]])->fetchColumn()===$child,
     'missing customer consent leaves the original booking and capacity unchanged');
 $higher=$transferService->transfer($child,$bookingIds[0],$b,null,null,null,null,true);
 verify($higher['service_match_method']==='code'&&$higher['provider_selection_method']==='automatic','cross-unit service and provider matching are automatic');
 verify($higher['destination_fee_irr']===12000&&$higher['top_up_required_irr']===2000&&$higher['refund_required_irr']===0,'higher destination tariff creates exact top-up balance');
 verify($higher['destination_time']==='09:00','automatic transfer selects the earliest eligible destination slot');
 $lower=$transferService->transfer($child,$bookingIds[1],$b,null,null,null,null,true);
 verify($lower['destination_fee_irr']===12000&&$lower['top_up_required_irr']===0&&$lower['refund_required_irr']===3000,'lower destination tariff creates exact refund obligation');
 verify($lower['destination_time']==='09:30','automatic selection skips provider capacity already consumed');
 $partial=$transferService->transfer($child,$bookingIds[2],$b,null,null,null,null,true);
 verify($partial['top_up_required_irr']===7000&&$partial['refund_required_irr']===0,'top-up includes unpaid source balance plus destination tariff difference');
 verify($partial['destination_time']==='10:00','automatic selection continues to the next provider-capacity slot');
 $manual=$transferService->transfer($child,$bookingIds[3],$b,null,null,$manualDestinationProvider,null,true);
 verify($manual['provider_selection_method']==='manual'
   &&$manual['destination_provider_id']===$manualDestinationProvider
   &&$manual['destination_fee_irr']===13000,
   'manager-selected cross-unit provider overrides automatic cheapest-provider selection and uses that provider tariff');


 $back=$transferService->transfer($b,$bookingIds[0],$child,null,null,null,null,true);
 verify($back['top_up_required_irr']===0&&$back['refund_required_irr']===0,'repeat transfer reuses original payment ownership without duplicating a charge or refund');
 $financialOwnership=query('SELECT organization_id,slot_id FROM booking_payment_intents WHERE id=?',[$paymentIds[0]])->fetch();
 verify((int)$financialOwnership['organization_id']===$child&&(int)$financialOwnership['slot_id']===$sourceSlotIds[0],'original bank payment ownership and source slot snapshot remain unchanged');
 $moved=query('SELECT b.slot_id,b.service_id,b.provider_id,b.fee_irr,s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=?',[$bookingIds[0]])->fetch();
 verify((int)$moved['organization_id']===$child&&(int)$moved['service_id']===$sourceService&&(int)$moved['provider_id']===$sourceProvider&&(int)$moved['fee_irr']===10000,'repeated transfer returns booking to the selected unit without changing original payment ownership');
 $refund=query('SELECT organization_id,amount_irr,reason,status FROM booking_refund_obligations WHERE booking_id=?',[$bookingIds[1]])->fetch();
 verify((int)$refund['organization_id']===$child&&(int)$refund['amount_irr']===3000&&$refund['reason']==='cross_unit_tariff_difference'&&$refund['status']==='awaiting_bank_details','lower tariff refund remains owned by source payment unit');
 verify((int)query('SELECT COUNT(*) FROM booking_cross_unit_transfer_history WHERE booking_id IN (?,?,?) AND customer_consent_recorded=1',[$bookingIds[0],$bookingIds[1],$bookingIds[2]])->fetchColumn()===4,'each completed transfer has immutable audit snapshot and recorded customer consent');

} finally {if(db()->inTransaction())db()->rollBack();}
