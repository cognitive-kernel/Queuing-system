<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function resourceAssignmentCheck(bool $ok,string $label): void {
    if(!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$date=(new DateTimeImmutable('+4 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Resource assignment test','resource-assignment-'.$suffix]);
$org=(int)$pdo->lastInsertId();
query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix,'0913'.substr($suffix,0,7),'Test','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
$manager=(int)$pdo->lastInsertId();
$_SESSION=[
 'user_id'=>$manager,
 'last_activity'=>time(),
 'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$manager])->fetchColumn())
];
query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$manager,$org]);
query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,30,10000)',[$org,'Resource assignment service']);
$service=(int)$pdo->lastInsertId();
$resources=[];
foreach(['Resource A','Resource B','Resource C'] as $name){
 query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity) VALUES(?,?,\'chair\',1)',[$org,$name]);
 $resources[$name]=(int)$pdo->lastInsertId();
 query('INSERT INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',[$org,$resources[$name],$service]);
}
query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,2,2,10000)',[$org,$date,'09:00','09:30']);
$slot=(int)$pdo->lastInsertId();
$bookings=[];
foreach([['A',$resources['Resource A']],['C',$resources['Resource C']]] as [$suffixName,$resource]){
 query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',[$suffix.'-'.$suffixName,'0914'.substr(hash('sha256',$suffixName.$suffix),0,7),'Customer',$suffixName,password_hash($suffixName,PASSWORD_DEFAULT)]);
 $customer=(int)$pdo->lastInsertId();
 query('INSERT INTO bookings(slot_id,customer_id,fee_irr,service_id,resource_id,reference_code) VALUES(?,?,?,?,?,?)',
  [$slot,$customer,10000,$service,$resource,strtoupper(bin2hex(random_bytes(8)))]);
 $bookings[$suffixName]=(int)$pdo->lastInsertId();
}
$db=new Queue\Infrastructure\Database($pdo);
$serviceHandler=new Queue\Service\ResourceAssignmentService($db);
$serviceHandler->assign($org,$bookings['A'],$resources['Resource B'],$resources['Resource A'],'تغییر منبع به دلیل نیاز عملیاتی');
resourceAssignmentCheck((int)query('SELECT resource_id FROM bookings WHERE id=?',[$bookings['A']])->fetchColumn()===$resources['Resource B'],'manager can reassign to an available qualified resource');
resourceAssignmentCheck((int)query('SELECT COUNT(*) FROM booking_resource_assignment_history WHERE booking_id=?',[$bookings['A']])->fetchColumn()===1,'manual resource change is retained in history');
resourceAssignmentCheck(query('SELECT reason FROM booking_resource_assignment_history WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$bookings['A']])->fetchColumn()==='تغییر منبع به دلیل نیاز عملیاتی','manual resource change records its reason');
resourceAssignmentCheck((int)query("SELECT COUNT(*) FROM audit_logs WHERE action='booking.resource_assigned' AND organization_id=?",[$org])->fetchColumn()===1,'manual resource change is audited');
$serviceHandler->assign($org,$bookings['A'],$resources['Resource B'],$resources['Resource B']);
resourceAssignmentCheck((int)query('SELECT COUNT(*) FROM booking_resource_assignment_history WHERE booking_id=?',[$bookings['A']])->fetchColumn()===1,'unchanged resource selection is a no-op');

$reject=static function(callable $action,int $status):void {
 try{$action();}catch(RuntimeException $error){if($error->getCode()===$status)return;throw $error;}
 throw new RuntimeException('Expected resource assignment rejection '.$status);
};
$reject(fn()=>$serviceHandler->assign($org,$bookings['A'],$resources['Resource C'],$resources['Resource B']),422);
$reject(fn()=>$serviceHandler->assign($org,$bookings['A'],$resources['Resource C'],$resources['Resource B'],'تغییر منبع آزمایشی'),409);
resourceAssignmentCheck((int)query('SELECT resource_id FROM bookings WHERE id=?',[$bookings['A']])->fetchColumn()===$resources['Resource B'],'overlap rejection leaves current resource unchanged');
$reject(fn()=>$serviceHandler->assign($org,$bookings['A'],$resources['Resource A'],$resources['Resource A']),409);

$token=bin2hex(random_bytes(32));
query(
 "INSERT INTO booking_payment_intents
  (public_token,organization_id,customer_id,slot_id,service_id,resource_id,booking_id,
   provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,
   status,capacity_reserved,expires_at)
  SELECT ?,?,customer_id,slot_id,service_id,resource_id,id,?,'zarinpal','test-only',10000,100,10000,
         'held',1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)
  FROM bookings WHERE id=?",
 [$token,$org,$org,$bookings['A']]
);
$reject(fn()=>$serviceHandler->assign($org,$bookings['A'],$resources['Resource A'],$resources['Resource B'],'تغییر منبع برای تست پرداخت'),409);
resourceAssignmentCheck((int)query('SELECT COUNT(*) FROM booking_resource_assignment_history WHERE booking_id=?',[$bookings['A']])->fetchColumn()===1,'payment hold rejection does not create history');
query('DELETE FROM booking_payment_intents WHERE public_token=?',[$token]);

echo "Resource assignment checks passed\n";
