<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function approvalAssert(bool $ok,string $label): void
{
    if(!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$org=0;
$users=[];
$slots=[];
$bookings=[];
try{
    query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Approval demo','approval-'.$suffix]);
    $org=(int)$pdo->lastInsertId();
    foreach(['manager','finance','customer','other-manager'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['approval-'.$name.'-'.$suffix,'Approval',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$users['manager'],$org]);
    query("INSERT INTO reception_operator_roles(organization_id,user_id,role,granted_by) VALUES(?,?,'finance',?)",
        [$org,$users['finance'],$users['manager']]);
    $login=static function(int $id) :void {
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['manager']);
    (new \Queue\Service\ReceptionDiscountPolicyService(new \Queue\Infrastructure\Database($pdo)))->save($org,['max_percent'=>'40','direct_percent'=>'10']);
    $day=(new DateTimeImmutable('+3 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach([1,2,3] as $n){
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$org,$day,sprintf('%02d:00',8+$n),sprintf('%02d:30',8+$n),100000]);
        $slot=(int)$pdo->lastInsertId();$slots[]=$slot;
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slot,$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
        $booking=(int)$pdo->lastInsertId();$bookings[]=$booking;
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',100000,?)",
            [$booking,$users['manager']]);
    }
    $service=new \Queue\Service\DiscountApprovalService(new \Queue\Infrastructure\Database($pdo));
    $token=static fn():string=>bin2hex(random_bytes(32));
    $login($users['finance']);
    $directToken=$token();
    $service->request($org,$bookings[0],$users['finance'],100000,
        ['discount_mode'=>'amount','amount'=>'8000','reason'=>'Direct','request_token'=>$directToken]);
    approvalAssert((int)query('SELECT COUNT(*) FROM reception_discounts WHERE booking_id=?',[$bookings[0]])->fetchColumn()===1,
        'direct finance discount applied');
    $pendingToken=$token();
    $service->request($org,$bookings[0],$users['finance'],100000,
        ['discount_mode'=>'amount','amount'=>'20000','reason'=>'Needs approval','request_token'=>$pendingToken]);
    $req=(int)query('SELECT id FROM reception_discount_requests WHERE request_token=?',[$pendingToken])->fetchColumn();
    approvalAssert($req>0,'large finance discount is pending');
    approvalAssert((int)query('SELECT COALESCE(SUM(amount_irr),0) FROM reception_discounts WHERE booking_id=?',[$bookings[0]])->fetchColumn()===8000,
        'pending request does not change outstanding balance');
    $duplicate=false;
    try{$service->request($org,$bookings[0],$users['finance'],100000,
        ['discount_mode'=>'amount','amount'=>'20000','reason'=>'Duplicate','request_token'=>$pendingToken]);}
    catch(RuntimeException $e){$duplicate=$e->getCode()===409;}
    approvalAssert($duplicate,'request token cannot be reused');
    $blocked=false;
    try{$service->decide($org,$req,'approve','');}catch(RuntimeException $e){$blocked=$e->getCode()===403;}
    approvalAssert($blocked,'finance operator cannot approve own discount');

    $login($users['manager']);
    $service->decide($org,$req,'approve','Approved by manager');
    approvalAssert((int)query('SELECT COALESCE(SUM(amount_irr),0) FROM reception_discounts WHERE booking_id=?',[$bookings[0]])->fetchColumn()===28000,
        'approval applies exactly once');
    $repeat=false;
    try{$service->decide($org,$req,'approve','Again');}catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    approvalAssert($repeat,'approved request cannot be approved twice');

    $login($users['finance']);
    $lateToken=$token();
    $service->request($org,$bookings[1],$users['finance'],100000,
        ['discount_mode'=>'amount','amount'=>'30000','reason'=>'Late approval','request_token'=>$lateToken]);
    $lateId=(int)query('SELECT id FROM reception_discount_requests WHERE request_token=?',[$lateToken])->fetchColumn();
    $login($users['manager']);
    query("INSERT INTO reception_discounts(booking_id,amount_irr,reason,actor_id,request_token) VALUES(?,?,?,?,?)",
        [$bookings[1],25000,'Concurrent adjustment',$users['manager'],$token()]);
    $lateBlocked=false;
    try{$service->decide($org,$lateId,'approve','');}catch(RuntimeException $e){$lateBlocked=$e->getCode()===409;}
    approvalAssert($lateBlocked,'approval rechecks remaining unit cap after other discounts');
    approvalAssert((string)query('SELECT status FROM reception_discount_requests WHERE id=?',[$lateId])->fetchColumn()==='pending',
        'failed approval keeps request pending');
    $service->decide($org,$lateId,'reject','Limit exceeded');
    approvalAssert((string)query('SELECT status FROM reception_discount_requests WHERE id=?',[$lateId])->fetchColumn()==='rejected',
        'rejection preserves request history');

    $login($users['finance']);
    $thirdToken=$token();
    $service->request($org,$bookings[2],$users['finance'],100000,
        ['discount_mode'=>'percent','amount'=>'20','reason'=>'Percentage','request_token'=>$thirdToken]);
    $thirdId=(int)query('SELECT id FROM reception_discount_requests WHERE request_token=?',[$thirdToken])->fetchColumn();
    approvalAssert((int)query('SELECT requested_irr FROM reception_discount_requests WHERE id=?',[$thirdId])->fetchColumn()===20000,
        'percentage amount snapshot is exact');
    echo "Discount direct threshold, approval, rejection, idempotency, and cap revalidation passed\n";
}finally{
    $_SESSION=$previousSession;
    foreach($bookings as $id){
        query('DELETE FROM reception_discount_requests WHERE booking_id=?',[$id]);
        query('DELETE FROM reception_discounts WHERE booking_id=?',[$id]);
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    if($org){
        query('DELETE FROM reception_discount_policies WHERE organization_id=?',[$org]);
        query('DELETE FROM reception_operator_roles WHERE organization_id=?',[$org]);
        query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
