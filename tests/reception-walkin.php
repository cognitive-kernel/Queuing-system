<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/core/form-helpers.php';

function walkinCheck(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException($label);
}
function walkinLogin(int $user): void {
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$user])->fetchColumn();
    $_SESSION=['user_id'=>$user,'last_activity'=>time(),'session_version'=>0,
              'password_fingerprint'=>passwordFingerprint($hash)];
}
function walkinRejected(callable $run,int $code,string $label): void {
    $rejected=false;
    try{$run();}catch(RuntimeException $e){$rejected=$e->getCode()===$code;}
    walkinCheck($rejected,$label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$org=0;$otherOrg=0;$manager=0;$staff=0;$service=0;$provider=0;
$mobile='0918'.str_pad((string)random_int(0,9999999),7,'0',STR_PAD_LEFT);
$today=new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
$future=$today->modify('+3 days')->format('Y-m-d');
try{
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Walkin unit','walkin-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Unrelated unit','other-walkin-'.$suffix]);
    $otherOrg=(int)$pdo->lastInsertId();
    foreach(['manager','staff'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['walkin-'.$name.'-'.$suffix,'Walkin',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $$name=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$manager,$org]);
    query("INSERT INTO reception_operator_roles(organization_id,user_id,role,granted_by) VALUES(?,?,'reception',?)",
        [$org,$staff,$manager]);
    $weekday=weekday($future);
    query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,30,2,140000)',
        [$org,$weekday,'09:00','11:00']);
    $walkin=new Queue\Service\WalkInBookingService(new Queue\Infrastructure\Database($pdo));
    $base=['walkin_phone'=>$mobile,'walkin_first'=>'مریم','walkin_last'=>'نمونه',
           'walkin_date'=>$future,'time'=>'09:00','request_token'=>bin2hex(random_bytes(32))];

    walkinLogin($staff);
    walkinCheck(canOperateReception($org) && !canOperateFinance($org),'reception-only role may book but cannot accept finance');
    walkinRejected(fn()=>$walkin->create($otherOrg,$base),403,'staff cannot create another tenant booking');
    walkinRejected(fn()=>$walkin->create($org,$base+['attend_now'=>'1']),422,'future booking cannot claim customer is already present');
    $first=$walkin->create($org,$base);
    $booking=(int)$first['booking_id'];
    walkinCheck(strlen($first['reference'])===16 && $first['fee_irr']===140000 && !$first['arrived'],
        'manual booking persists full fee without claiming a PSP payment');
    walkinCheck((int)query('SELECT booked_count FROM slots WHERE organization_id=? AND slot_date=? AND start_time=?',[$org,$future,'09:00'])->fetchColumn()===1,
        'first walk-in consumes exactly one capacity');
    walkinCheck(query('SELECT booking_id FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn()===false,
        'future booking is not admitted prematurely');
    $customer=query('SELECT id,first_name,last_name FROM users WHERE phone=?',[$mobile])->fetch();
    walkinCheck((int)$customer['id']>0 && $customer['first_name']==='مریم','new customer created with normalized phone');
    $retry=$walkin->create($org,$base);
    walkinCheck($retry['booking_id']===$booking && $retry['reference']===$first['reference'],'retry returns original booking');
    walkinCheck((int)query('SELECT booked_count FROM slots WHERE organization_id=? AND slot_date=? AND start_time=?',[$org,$future,'09:00'])->fetchColumn()===1,
        'same token cannot reserve twice');
    $mismatch=$base;$mismatch['walkin_phone']='0910'.substr($mobile,4);
    walkinRejected(fn()=>$walkin->create($org,$mismatch),409,'token cannot be reused for a different phone');
    $duplicate=$base;$duplicate['request_token']=bin2hex(random_bytes(32));
    walkinRejected(fn()=>$walkin->create($org,$duplicate),409,'same customer and slot cannot be booked twice');
    walkinCheck((int)query('SELECT COUNT(*) FROM users WHERE phone=?',[$mobile])->fetchColumn()===1,
        'existing customer profile is never duplicated');
    $noNames=$base;
    $noNames['walkin_phone']='0917'.str_pad((string)random_int(0,9999999),7,'0',STR_PAD_LEFT);
    $noNames['request_token']=bin2hex(random_bytes(32));
    $noNames['walkin_first']='';$noNames['walkin_last']='';
    walkinRejected(fn()=>$walkin->create($org,$noNames),422,'new customer requires first and last names');

    query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$org,'Provider walkin']);
    $provider=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,2)',
        [$provider,$weekday,'09:00','11:00']);
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,30,280000)',
        [$org,'Consultation']);
    $service=(int)$pdo->lastInsertId();
    query('INSERT INTO provider_services(provider_id,service_id,active) VALUES(?,?,1)',[$provider,$service]);
    $serviceForm=['walkin_phone'=>$mobile,'walkin_first'=>'Do not','walkin_last'=>'Overwrite',
        'walkin_date'=>$future,'selection'=>'09:30|'.$service.'|'.$provider.'|0',
        'request_token'=>bin2hex(random_bytes(32))];
    $paid=$walkin->create($org,$serviceForm);
    walkinCheck($paid['fee_irr']===280000 && !$paid['arrived'],'paid service may be booked by receptionist without pretending paid');
    walkinCheck((int)query('SELECT COUNT(*) FROM booking_provider_assignments WHERE booking_id=? AND assigned_by=?',
        [$paid['booking_id'],$staff])->fetchColumn()===1,'provider assignment records receptionist');
    walkinCheck((int)query('SELECT COUNT(*) FROM booking_payment_intents WHERE booking_id=?',[$paid['booking_id']])->fetchColumn()===0,
        'walkin creates no forged payment intent or confirmed payment');
    walkinCheck((int)query('SELECT COUNT(*) FROM reception_receipts WHERE booking_id=?',[$paid['booking_id']])->fetchColumn()===0,
        'walkin never creates accepted cashier receipts');
    walkinCheck(query('SELECT first_name FROM users WHERE id=?',[$customer['id']])->fetchColumn()==='مریم',
        'reusing a phone does not overwrite customer identity');
    $wrong=$serviceForm;$wrong['selection']='09:30|'.$service.'|'.($provider+10000000).'|0';
    $wrong['request_token']=bin2hex(random_bytes(32));
    walkinRejected(fn()=>$walkin->create($org,$wrong),409,'foreign or missing provider is rejected');

    // Always verify a same-day arrival when the current local time leaves
    // enough room for a future 30-minute schedule window.
    $next=(int)(ceil((toSeconds($today->format('H:i'))+3600)/1800)*1800);
    if($next+1800<=23*3600+59*60) {
        $start=timeOf($next);$end=timeOf($next+1800);
        $current=weekday($today->format('Y-m-d'));
        query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,30,2,140000)',
            [$org,$current,$start,$end]);
        query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,2)',
            [$provider,$current,$start,$end]);
        $nowForm=['walkin_phone'=>$mobile,'walkin_date'=>$today->format('Y-m-d'),
                  'selection'=>$start.'|'.$service.'|'.$provider.'|0',
                  'attend_now'=>'1','request_token'=>bin2hex(random_bytes(32))];
        $present=$walkin->create($org,$nowForm);
        walkinCheck($present['arrived'] && strlen((string)$present['public_number'])===12,
            'same-day visitor receives public queue number');
        walkinCheck(query('SELECT attendance FROM booking_receptions WHERE booking_id=?',[$present['booking_id']])->fetchColumn()==='arrived',
            'attendance recorded in same unit-locked transaction');
        walkinCheck(query('SELECT status FROM queue_tickets WHERE booking_id=?',[$present['booking_id']])->fetchColumn()==='waiting',
            'same-day visitor enters waiting queue');
        walkinCheck((int)query("SELECT COUNT(*) FROM queue_events e JOIN queue_tickets q ON q.id=e.ticket_id WHERE q.booking_id=? AND e.event_type='admitted'",[$present['booking_id']])->fetchColumn()===1,
            'only one admitted event is recorded');
        $again=$walkin->create($org,$nowForm);
        walkinCheck($again['booking_id']===$present['booking_id'],'arrival retry does not admit a second ticket');
    }

    walkinLogin($manager);
    walkinCheck(canOperateReception($org),'manager may book in own unit');
    echo "Walk-in customer registration, role, capacity, payment separation, idempotency and queue checks passed\n";
}finally{
    $_SESSION=$previousSession;
    if($org>0){
        $ids=query('SELECT b.id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.organization_id=?',[$org])->fetchAll();
        foreach($ids as $row){
            $bookingId=(int)$row['id'];
            query('DELETE e FROM queue_events e JOIN queue_tickets t ON t.id=e.ticket_id WHERE t.booking_id=?',[$bookingId]);
            foreach(['booking_sms_outbox','booking_reminders','queue_tickets','booking_receptions',
                    'reception_walkin_bookings','booking_provider_assignments'] as $table)
                query('DELETE FROM '.$table.' WHERE '.($table==='booking_provider_assignments'?'booking_id':'booking_id').'=?',[$bookingId]);
            query('DELETE FROM bookings WHERE id=?',[$bookingId]);
        }
        query('DELETE FROM slots WHERE organization_id=?',[$org]);
        if($provider)query('DELETE FROM provider_weekly_hours WHERE provider_id=?',[$provider]);
        if($provider)query('DELETE FROM provider_services WHERE provider_id=?',[$provider]);
        if($service)query('DELETE FROM service_types WHERE id=?',[$service]);
        if($provider)query('DELETE FROM service_providers WHERE id=?',[$provider]);
        query('DELETE FROM weekly_hours WHERE organization_id=?',[$org]);
        query('DELETE FROM reception_operator_roles WHERE organization_id=?',[$org]);
        query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
    if($otherOrg)query('DELETE FROM organizations WHERE id=?',[$otherOrg]);
    if($manager)query('DELETE FROM users WHERE id=?',[$manager]);
    if($staff)query('DELETE FROM users WHERE id=?',[$staff]);
    query('DELETE FROM users WHERE phone=?',[$mobile]);
}
