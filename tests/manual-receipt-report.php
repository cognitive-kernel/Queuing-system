<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/repositories/reports.php';
require dirname(__DIR__).'/src/repositories/sms-reports.php';
require dirname(__DIR__).'/src/repositories/payment-reports.php';
require dirname(__DIR__).'/src/repositories/payment-history.php';
require dirname(__DIR__).'/src/repositories/manual-receipt-reports.php';

function manualReportAssert(bool $ok,string $label): void
{
    if(!$ok) throw new RuntimeException($label);
}
$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$slots=[];$bookings=[];$receipts=[];$accounts=[];
try {
    foreach(['parent','child','other'] as $label){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Manual report '.$label,'manual-report-'.$label.'-'.$suffix]);
        $orgs[$label]=(int)$pdo->lastInsertId();
    }
    query('UPDATE organizations SET parent_id=? WHERE id=?',[$orgs['parent'],$orgs['child']]);
    foreach(['manager','customer'] as $label){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['manual-report-'.$label.'-'.$suffix,'Manual',$label,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$label]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['parent']]);
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$users['manager']])->fetchColumn();
    $_SESSION=['user_id'=>$users['manager'],'last_activity'=>time(),'session_version'=>0,
        'password_fingerprint'=>passwordFingerprint($hash)];
    $day=(new DateTimeImmutable('+5 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['child','other'] as $name){
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,?,?,?)',
            [$orgs[$name],$day,'09:00','09:30',1,1,100000]);
        $slots[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$name],$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$name]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',100000,?)",
            [$bookings[$name],$users['manager']]);
        query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'pos',?,?)",
            [$orgs[$name],'POS '.$name,'pos-report-'.$name.'-'.$suffix]);
        $accounts[$name]=(int)$pdo->lastInsertId();
    }
    $make=static function(string $label,string $unit,string $method,int $amount,int $account=0)
        use ($bookings,$users,$pdo,&$receipts):void{
        query('INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token) VALUES(?,?,?,?,?,UTC_TIMESTAMP(),?,?)',
            [$bookings[$unit],$method,$account?:null,$amount,$method==='cash'?null:'ref-'.$label.'-'.bin2hex(random_bytes(4)),
             $users['manager'],bin2hex(random_bytes(32))]);
        $receipts[$label]=(int)$pdo->lastInsertId();
    };
    $make('cash','child','cash',10000);
    $make('accepted','child','pos',20000,$accounts['child']);
    $make('pending','child','pos',30000,$accounts['child']);
    $make('rejected','child','pos',15000,$accounts['child']);
    $make('foreign','other','pos',99999,$accounts['other']);
    query('INSERT INTO reception_receipt_corrections(receipt_id,amount_irr,reason,request_token,requested_by,approved_by) VALUES(?,?,?,?,?,?)',
        [$receipts['accepted'],5000,'Correction',bin2hex(random_bytes(32)),$users['manager'],$users['manager']]);
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,evidence_reference,reason) VALUES(?,'accepted',?,'proof-1','Checked')",
        [$receipts['accepted'],$users['manager']]);
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason) VALUES(?,'rejected',?,'Unmatched')",
        [$receipts['rejected'],$users['manager']]);

    $summary=manualReceiptReportSummary($orgs['parent'],$day,$day);
    manualReportAssert(count($summary)===2,'child cash and POS groups only');
    $byMethod=[];
    foreach($summary as $row)$byMethod[$row['method']]=$row;
    manualReportAssert((int)$byMethod['cash']['accepted_irr']===10000
        && (int)$byMethod['cash']['pending_irr']===0,'cash is internally recorded');
    manualReportAssert((int)$byMethod['pos']['gross_irr']===65000
        && (int)$byMethod['pos']['corrected_irr']===5000
        && (int)$byMethod['pos']['accepted_irr']===15000
        && (int)$byMethod['pos']['pending_irr']===30000
        && (int)$byMethod['pos']['rejected_irr']===15000,
        'correction, accepted, pending and rejected amounts are disjoint');

    $rows=manualReceiptReportRows($orgs['parent'],$day,$day)->fetchAll();
    manualReportAssert(count($rows)===4,'full export returns all child receipts and no foreign receipts');
    $status=[];
    foreach($rows as $row)$status[$row['receipt_id']]=$row;
    manualReportAssert((int)$status[$receipts['accepted']]['net_irr']===15000
        && $status[$receipts['accepted']]['review_status']==='accepted',
        'export uses net corrected amount and internal review status');
    manualReportAssert($status[$receipts['pending']]['review_status']==='pending'
        && (int)$status[$receipts['pending']]['pending_irr']===30000,
        'pending submission is clearly labeled, not bank verified');

    foreach([['2025-02-29','2025-03-01'],['2025-03-01','2025-02-28'],['2024-01-01','2025-01-03']] as [$from,$to]){
        foreach([
            static fn()=>manualReceiptReportSummary($orgs['parent'],$from,$to),
            static fn()=>manualReceiptReportRows($orgs['parent'],$from,$to),
        ] as $call){
            $invalid=false;
            try{$call();}catch(RuntimeException $e){$invalid=$e->getCode()===422;}
            manualReportAssert($invalid,'report validates invalid period');
        }
    }
    $unauthorized=false;
    try{manualReceiptReportRows($orgs['other'],$day,$day);}
    catch(RuntimeException $e){$unauthorized=$e->getCode()===403;}
    manualReportAssert($unauthorized,'foreign unit cannot request report');

    echo "Manual collection report: tenant isolation, correction sums, status and period checks passed\n";
}finally{
    $_SESSION=$previousSession;
    foreach($receipts as $id){
        query('DELETE FROM reception_receipt_reviews WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipt_corrections WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipts WHERE id=?',[$id]);
    }
    foreach($bookings as $id){
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($accounts as $id)query('DELETE FROM reception_payment_accounts WHERE id=?',[$id]);
    if(isset($orgs['child']))query('DELETE FROM organizations WHERE id=?',[$orgs['child']]);
    if(isset($orgs['other']))query('DELETE FROM organizations WHERE id=?',[$orgs['other']]);
    if(isset($orgs['parent']))query('DELETE FROM organization_users WHERE organization_id=?',[$orgs['parent']]);
    if(isset($orgs['parent']))query('DELETE FROM organizations WHERE id=?',[$orgs['parent']]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
