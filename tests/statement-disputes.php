<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';

function disputeCheck(bool $ok,string $label): void
{
    if(!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];$users=[];$accounts=[];$slots=[];$bookings=[];$receipts=[];$imports=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',
            ['Dispute '.$name,'dispute-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reviewer','arbiter','customer'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['dispute-'.$name.'-'.$suffix,'Dispute',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reviewer','arbiter'] as $name){
        query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
            [$users[$name],$orgs['mine']]);
    }
    $login=static function(int $id):void{
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['reviewer']);
    $day=(new DateTimeImmutable('+2 days',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    foreach(['mine','other'] as $name){
        query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'pos',?,?)",
            [$orgs[$name],'POS '.$name,'dispute-device-'.$name.'-'.$suffix]);
        $accounts[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO slots(organization_id,slot_date,start_time,end_time,capacity,booked_count,price_irr) VALUES(?,?,?,?,1,1,?)',
            [$orgs[$name],$day,'09:00','09:30',100000]);
        $slots[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO bookings(slot_id,customer_id,fee_irr,reference_code) VALUES(?,?,?,?)',
            [$slots[$name],$users['customer'],100000,strtoupper(bin2hex(random_bytes(8)))]);
        $bookings[$name]=(int)$pdo->lastInsertId();
        query("INSERT INTO booking_receptions(booking_id,attendance,service_fee_irr,updated_by) VALUES(?,'arrived',100000,?)",
            [$bookings[$name],$users['reviewer']]);
    }
    $makeReceipt=static function(string $key,string $org,int $amount,int $actor) use($pdo,$accounts,$bookings,$suffix,&$receipts):void{
        query("INSERT INTO reception_receipts(booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token)
               VALUES(?,'pos',?,?,?,UTC_TIMESTAMP(),?,?)",
            [$bookings[$org],$accounts[$org],$amount,'dispute-'.$key.'-'.$suffix,$actor,bin2hex(random_bytes(32))]);
        $receipts[$key]=(int)$pdo->lastInsertId();
    };
    $makeReceipt('manual','mine',30000,$users['manager']);
    // Manually linked receipts require an independent accepted review.
    // First exercise the pending state, then approve with a distinct reviewer.
    $makeReceipt('rejected','mine',30000,$users['manager']);
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
           VALUES(?,'rejected',?,'Evidence invalid','reject-proof')",
        [$receipts['rejected'],$users['reviewer']]);
    $makeReceipt('wrong','mine',31000,$users['manager']);
    $makeReceipt('self','mine',30000,$users['arbiter']);
    $makeReceipt('wrong-method','mine',30000,$users['manager']);
    // Legacy-imported receipt claims transfer while the account is POS.
    query("UPDATE reception_receipts SET method='transfer' WHERE id=?",[$receipts['wrong-method']]);
    foreach(['self','wrong-method'] as $key){
        query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
               VALUES(?,'accepted',?,'Independent receipt review','proof-accepted')",
            [$receipts[$key],$users['reviewer']]);
    }
    $makeReceipt('foreign','other',30000,$users['manager']);
    $import=new \Queue\Service\BankStatementImportService(new \Queue\Infrastructure\Database($pdo));
    $csv="external_id,amount_irr,posted_at,description\n".
        'noexact-'.$suffix.",30000,2026-12-14 08:00:00,Document review\n".
        'other-'.$suffix.",32000,2026-12-14 08:00:00,No match\n";
    $res=$import->ingest($orgs['mine'],$accounts['mine'],$csv,'Sample bank statement');
    $imports[]=$res['import_id'];
    disputeCheck($res['matched']===0 && $res['unmatched']===2,'initial matches are unresolved');
    $rows=query('SELECT id FROM reception_statement_lines WHERE import_id=? ORDER BY line_number',[$res['import_id']])->fetchAll();
    $service=new \Queue\Service\BankStatementDisputeService(new \Queue\Infrastructure\Database($pdo));
    disputeCheck(count($service->queue($orgs['mine']))===2,'only own discrepancies shown');
    $login($users['arbiter']);
    $badAmount=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['wrong'],'Mismatch','file-1');}
    catch(RuntimeException $e){$badAmount=$e->getCode()===409;}
    disputeCheck($badAmount,'mismatched amount blocked');
    $pending=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],'Pending must fail','pending-proof');}
    catch(RuntimeException $e){$pending=$e->getCode()===409;}
    disputeCheck($pending,'a pending receipt cannot bypass independent acceptance');
    $rejected=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['rejected'],'Rejected must fail','rejected-proof');}
    catch(RuntimeException $e){$rejected=$e->getCode()===409;}
    disputeCheck($rejected,'a rejected receipt cannot be manually linked');
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
           VALUES(?,'accepted',?,'Independent source reviewed','accepted-proof')",
        [$receipts['manual'],$users['reviewer']]);
    // Re-login as the uploader: a manager cannot authorize their own upload.
    $login($users['reviewer']);
    $uploaderQueue=$service->queue($orgs['mine']);
    disputeCheck($uploaderQueue[0]['linkable_receipts']===[],
        'statement uploader is not offered receipts for self-approval');
    $selfImport=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],
        'Same person as importer','self-import-proof');}
    catch(RuntimeException $e){$selfImport=$e->getCode()===403;}
    disputeCheck($selfImport,'bank statement uploader cannot manually approve its own file');
    $login($users['arbiter']);
    $guidedQueue=$service->queue($orgs['mine']);
    $guidedLine=null;
    foreach($guidedQueue as $queuedLine){
        if((int)$queuedLine['id']===(int)$rows[0]['id']){$guidedLine=$queuedLine;break;}
    }
    $guided=$guidedLine['linkable_receipts']??[];
    disputeCheck(count($guided)===1 && $guided[0]['receipt_id']===$receipts['manual'],
        'manager receives only the eligible account/amount/reviewed receipt choice for its statement line');
    $wrongMethod=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['wrong-method'],
        'Wrong receipt method','account-method-proof');}
    catch(RuntimeException $e){$wrongMethod=$e->getCode()===409;}
    disputeCheck($wrongMethod,'POS account cannot be linked to a transfer receipt');
    $self=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['self'],'Self match','file-2');}
    catch(RuntimeException $e){$self=$e->getCode()===409;}
    disputeCheck($self,'receipt entry actor cannot approve own link');
    $foreign=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['foreign'],'Foreign','file-3');}
    catch(RuntimeException $e){$foreign=$e->getCode()===409;}
    disputeCheck($foreign,'foreign receipt cannot be linked');
    $ok=$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],'Checked documented receipt','proof-verified');
    disputeCheck($ok['decision']==='manual_link' && $ok['receipt_id']===$receipts['manual'],'manual review recorded');
    $afterLink=$service->queue($orgs['mine']);
    disputeCheck($afterLink[0]['linkable_receipts']===[],
        'a receipt already linked by a dispute decision is no longer offered');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_lines WHERE id=? AND receipt_id IS NULL',[$rows[0]['id']])->fetchColumn()===1,
        'original statement remains immutable');
    $repeat=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],'Again','proof-verified');}
    catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    disputeCheck($repeat,'cannot decide twice');
    $second=$service->decide($orgs['mine'],(int)$rows[1]['id'],'investigate',null,'Investigate reference','proof-other');
    disputeCheck($second['decision']==='investigate','investigation decision recorded');
    $seen=$service->queue($orgs['mine']);
    disputeCheck(count($seen)===2 && count(array_filter($seen,static fn($r):bool=>$r['decision']!==null))===2,
        'history includes all decisions');

    $cross=false;
    try{$service->decide($orgs['other'],(int)$rows[0]['id'],'investigate',null,'Cross','file-4');}
    catch(RuntimeException $e){$cross=$e->getCode()===403;}
    disputeCheck($cross,'unauthorized unit blocked');
    $login($users['customer']);
    $role=false;
    try{$service->queue($orgs['mine']);}
    catch(RuntimeException $e){$role=$e->getCode()===403;}
    disputeCheck($role,'non-manager cannot view dispute records');

    echo "Statement dispute: separate importer/approver, account method, tenant, immutable decision, amount and duplicates passed\n";
}finally{
    $_SESSION=$previousSession;
    foreach($imports as $id){
        query('DELETE FROM reception_statement_dispute_decisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_lines WHERE import_id=?',[$id]);
        query('DELETE FROM reception_statement_imports WHERE id=?',[$id]);
    }
    foreach($receipts as $id){
        query('DELETE FROM reception_receipt_reviews WHERE receipt_id=?',[$id]);
        query('DELETE FROM reception_receipts WHERE id=?',[$id]);
    }
    foreach($bookings as $id){
        query('DELETE FROM booking_receptions WHERE booking_id=?',[$id]);
        query('DELETE FROM bookings WHERE id=?',[$id]);
    }
    foreach($slots as $id)query('DELETE FROM slots WHERE id=?',[$id]);
    foreach($accounts as $id)query('DELETE FROM reception_payment_accounts WHERE id=?',[$id]);
    foreach(['manager','reviewer','arbiter'] as $role)query('DELETE FROM organization_users WHERE user_id=? AND organization_id=?',[$users[$role],$orgs['mine']]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
