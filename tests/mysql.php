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

} finally {db()->rollBack();}
