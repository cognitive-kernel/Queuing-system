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
$orgs=[];$users=[];$accounts=[];$slots=[];$bookings=[];$receipts=[];$payments=[];$imports=[];$obligations=[];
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
    $receiptReference=(string)query('SELECT transaction_reference FROM reception_receipts WHERE id=?',[$receipts['manual']])->fetchColumn();
    $receiptFollowup=$import->ingest($orgs['mine'],$accounts['mine'],
        "external_id,amount_irr,posted_at,description\n".$receiptReference.",30000,2026-12-14 08:00:00,Already decided receipt\n",
        'Manual receipt decision exclusion');
    $imports[]=$receiptFollowup['import_id'];
    disputeCheck($receiptFollowup['matched']===0 && $receiptFollowup['unmatched']===1,
        'a receipt already linked by a manual dispute decision is excluded from automatic matching');
    $afterLink=$service->queue($orgs['mine']);
    disputeCheck($afterLink[0]['linkable_receipts']===[],
        'a receipt already linked by a dispute decision is no longer offered');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_lines WHERE id=? AND receipt_id IS NULL',[$rows[0]['id']])->fetchColumn()===1,
        'original statement remains immutable');
    $repeat=false;
    try{$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],'Again','proof-verified');}
    catch(RuntimeException $e){$repeat=$e->getCode()===409;}
    disputeCheck($repeat,'cannot decide twice');
    $decisionRevisionService=new \Queue\Service\BankStatementDisputeRevisionService(new \Queue\Infrastructure\Database($pdo));
    $reopened=$decisionRevisionService->reopen($orgs['mine'],(int)$rows[0]['id'],
        'Previous manual link needs a second review','dispute-reopen-001');
    disputeCheck($reopened['statement_line_id']===(int)$rows[0]['id'],'manager can reopen a recorded manual decision');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_dispute_revisions
        WHERE statement_line_id=? AND previous_decision=? AND previous_receipt_id=? AND reopened_by=?',
        [$rows[0]['id'],'manual_link',$receipts['manual'],$users['arbiter']])->fetchColumn()===1,
        'reopening stores the complete previous decision and actor in append-only history');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_dispute_decisions WHERE statement_line_id=?',
        [$rows[0]['id']])->fetchColumn()===0,'reopened decision is removed from the active decision queue');
    $redone=$service->decide($orgs['mine'],(int)$rows[0]['id'],'manual_link',$receipts['manual'],
        'Second review confirms the same receipt','proof-verified-again');
    disputeCheck($redone['decision']==='manual_link' && $redone['receipt_id']===$receipts['manual'],
        'manager can register a fresh decision after reopening');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_dispute_revisions WHERE statement_line_id=?',
        [$rows[0]['id']])->fetchColumn()===1,'redecision does not overwrite the reopening audit trail');
    $second=$service->decide($orgs['mine'],(int)$rows[1]['id'],'investigate',null,'Investigate reference','proof-other');
    disputeCheck($second['decision']==='investigate','investigation decision recorded');
    $seen=$service->queue($orgs['mine']);
    disputeCheck(count($seen)===3 && count(array_filter($seen,static fn($r):bool=>$r['decision']!==null))===2,
        'history includes all decisions');

    // An ambiguous bank-account line may be manually linked to one verified
    // gateway payment by a second manager, without rewriting the statement.
    query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'transfer',?,?)",
        [$orgs['mine'],'Bank transfer','IR987654321098765432109876']);
    $accounts['transfer']=(int)$pdo->lastInsertId();
    $gatewayReference='ambiguous-gateway-'.$suffix;
    foreach([1,2] as $n){
        $token=bin2hex(random_bytes(32));
        query("INSERT INTO booking_payment_intents
            (public_token,organization_id,customer_id,slot_id,provider_owner_id,provider,
             merchant_snapshot,total_irr,deposit_percent,payable_irr,status,provider_reference,paid_at,expires_at)
            VALUES(?,?,?,?,?,'zarinpal','fixture',50000,100,50000,'review',?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY))",
            [$token,$orgs['mine'],$users['customer'],$slots['mine'],$orgs['mine'],$gatewayReference]);
        $payments[]=(int)$pdo->lastInsertId();
    }
    $login($users['reviewer']);
    $gatewayImport=$import->ingest($orgs['mine'],$accounts['transfer'],
        "external_id,amount_irr,posted_at,description\n".$gatewayReference.",50000,2026-12-14 08:00:00,Ambiguous gateway\n",
        'Ambiguous gateway statement');
    $imports[]=$gatewayImport['import_id'];
    disputeCheck($gatewayImport['ambiguous']===1,'duplicate verified gateway references remain ambiguous');
    $gatewayLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$gatewayImport['import_id']])->fetchColumn();
    $login($users['reviewer']);
    $selfPaymentLink=false;
    try{$service->decide($orgs['mine'],$gatewayLine,'manual_payment_link',null,
        'Uploader cannot approve','gateway-self-proof',$payments[0]);}
    catch(RuntimeException $e){$selfPaymentLink=$e->getCode()===403;}
    disputeCheck($selfPaymentLink,'statement uploader cannot approve a gateway payment link from own file');
    $login($users['arbiter']);
    $gatewayQueue=$service->queue($orgs['mine']);
    $gatewayEntry=null;
    foreach($gatewayQueue as $queued){if((int)$queued['id']===$gatewayLine){$gatewayEntry=$queued;break;}}
    disputeCheck(count($gatewayEntry['linkable_payments']??[])===2,
        'independent manager sees only exact verified gateway payment candidates');
    $gatewayDecision=$service->decide($orgs['mine'],$gatewayLine,'manual_payment_link',null,
        'Selected after independent review','gateway-bank-proof',$payments[0]);
    disputeCheck($gatewayDecision['payment_intent_id']===$payments[0]
        &&$gatewayDecision['receipt_id']===null,
        'manual gateway link is recorded as an immutable separate decision');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_lines WHERE id=? AND payment_intent_id IS NULL',
        [$gatewayLine])->fetchColumn()===1,
        'manual decision does not rewrite the imported statement line');
    query("INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,'transfer',?,?)",
        [$orgs['mine'],'Second bank transfer','IR123456789012345678901234']);
    $accounts['transfer2']=(int)$pdo->lastInsertId();
    $paymentFollowup=$import->ingest($orgs['mine'],$accounts['transfer2'],
        "external_id,amount_irr,posted_at,description\n".$gatewayReference.",50000,2026-12-14 08:00:00,Manual payment decision\n",
        'Manual gateway decision exclusion');
    $imports[]=$paymentFollowup['import_id'];
    disputeCheck($paymentFollowup['matched']===1,
        'automatic matching skips the manually decided gateway payment and selects the remaining exact candidate');
    $paymentFollowupLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$paymentFollowup['import_id']])->fetchColumn();
    disputeCheck((int)query('SELECT payment_intent_id FROM reception_statement_lines WHERE id=?',[$paymentFollowupLine])->fetchColumn()===$payments[1],
        'automatic gateway matching selects only the not-yet-decided payment');

    // An ambiguous outgoing refund can be resolved manually by an independent manager.
    $refundReference='ambiguous-refund-'.$suffix;
    $login($users['reviewer']);
    foreach([1,2] as $n){
        query("INSERT INTO booking_refund_obligations
            (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
            VALUES(?,?,?,25000,'booking_cancellation','paid',?,'var/private/refund-proofs/dispute-fixture.pdf',UTC_TIMESTAMP())",
            [$payments[0],$bookings['mine'],$orgs['mine'],$refundReference]);
        $obligations[]=(int)$pdo->lastInsertId();
    }
    $refundImport=$import->ingest($orgs['mine'],$accounts['transfer'],
        "external_id,amount_irr,posted_at,description\n".$refundReference.",-25000,2026-12-14 08:00:00,Ambiguous refund\n",
        'Ambiguous refund statement');
    $imports[]=$refundImport['import_id'];
    disputeCheck($refundImport['ambiguous']===1,'duplicate exact refund references remain ambiguous for manual review');
    $refundLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$refundImport['import_id']])->fetchColumn();
    $login($users['reviewer']);
    $selfRefundLink=false;
    try{$service->decide($orgs['mine'],$refundLine,'manual_refund_link',null,
        'Uploader cannot approve','refund-self-proof',null,$obligations[0]);}
    catch(RuntimeException $e){$selfRefundLink=$e->getCode()===403;}
    disputeCheck($selfRefundLink,'statement uploader cannot approve a manual refund link from own file');
    $login($users['arbiter']);
    $refundQueue=$service->queue($orgs['mine']);
    $refundEntry=null;
    foreach($refundQueue as $queued){if((int)$queued['id']===$refundLine){$refundEntry=$queued;break;}}
    disputeCheck(count($refundEntry['linkable_refunds']??[])===2,
        'independent manager sees exact paid refund candidates for debit line');
    $refundDecision=$service->decide($orgs['mine'],$refundLine,'manual_refund_link',null,
        'Selected after independent review','refund-bank-proof',null,$obligations[0]);
    disputeCheck($refundDecision['refund_obligation_id']===$obligations[0]
        &&$refundDecision['receipt_id']===null && $refundDecision['payment_intent_id']===null,
        'manual refund link is stored as a typed decision');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_lines WHERE id=? AND refund_obligation_id IS NULL',
        [$refundLine])->fetchColumn()===1,
        'manual refund decision does not rewrite imported statement evidence');
    $login($users['reviewer']);
    $refundFollowup=$import->ingest($orgs['mine'],$accounts['transfer2'],
        "external_id,amount_irr,posted_at,description\n".$refundReference.",-25000,2026-12-14 08:00:00,Manual refund decision\n",
        'Manual refund decision exclusion');
    $imports[]=$refundFollowup['import_id'];
    $login($users['arbiter']);
    disputeCheck($refundFollowup['matched']===1,
        'automatic matching skips the manually decided refund and selects the remaining exact candidate');
    $refundFollowupLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$refundFollowup['import_id']])->fetchColumn();
    disputeCheck((int)query('SELECT refund_obligation_id FROM reception_statement_lines WHERE id=?',[$refundFollowupLine])->fetchColumn()===$obligations[1],
        'automatic refund matching selects only the not-yet-decided refund');
    $duplicateRefundRevision=false;
    try{(new \Queue\Service\BankStatementMatchRevisionService(new \Queue\Infrastructure\Database($pdo)))
        ->revise($orgs['mine'],$refundFollowupLine,null,null,'Reuse manually decided refund','refund-duplicate-revision',$obligations[0]);}
    catch(RuntimeException $e){$duplicateRefundRevision=$e->getCode()===409;}
    disputeCheck($duplicateRefundRevision,'automatic match revision cannot reuse a refund already linked by a manual decision');
    query("INSERT INTO booking_refund_obligations
        (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
        VALUES(?,?,?,25000,'booking_cancellation','paid',?,'var/private/refund-proofs/dispute-fixture.pdf',UTC_TIMESTAMP())",
        [$payments[0],$bookings['mine'],$orgs['mine'],$refundReference]);
    $obligations[]=(int)$pdo->lastInsertId();
    $refundRevision=(new \Queue\Service\BankStatementDisputeRevisionService(new \Queue\Infrastructure\Database($pdo)))
        ->reopen($orgs['mine'],$refundLine,'Refund link needs another review','refund-reopen-proof');
    disputeCheck($refundRevision['statement_line_id']===$refundLine,'manual refund decision can be reopened');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_dispute_revisions
        WHERE statement_line_id=? AND previous_decision=? AND previous_refund_obligation_id=?',
        [$refundLine,'manual_refund_link',$obligations[0]])->fetchColumn()===1,
        'reopening preserves the previous refund target in append-only history');
    $refundRedo=$service->decide($orgs['mine'],$refundLine,'manual_refund_link',null,
        'Second independent review','refund-bank-proof-2',null,$obligations[2]);
    disputeCheck($refundRedo['refund_obligation_id']===$obligations[2],
        'manager can register a new refund decision after reopening');

    // M08 permits a verified-payment refund obligation without a booking.
    // It must remain selectable when reconciling the corresponding bank debit.
    $orphanRefundReference='orphan-refund-'.$suffix;
    foreach([1,2] as $n){
        query("INSERT INTO booking_refund_obligations
            (payment_id,booking_id,organization_id,amount_irr,reason,status,external_reference,proof_reference,paid_at)
            VALUES(?,NULL,?,18000,'verified_payment_reconciliation','paid',?,'var/private/refund-proofs/orphan-dispute-fixture.pdf',UTC_TIMESTAMP())",
            [$payments[0],$orgs['mine'],$orphanRefundReference]);
        $obligations[]=(int)$pdo->lastInsertId();
    }
    // A different manager must approve the statement imported by this user.
    $login($users['reviewer']);
    $orphanImport=$import->ingest($orgs['mine'],$accounts['transfer'],
        "external_id,amount_irr,posted_at,description\n".$orphanRefundReference.",-18000,2026-12-14 08:00:00,Verified payment refund without booking\n",
        'Orphan verified-payment refund statement');
    $imports[]=$orphanImport['import_id'];
    disputeCheck($orphanImport['ambiguous']===1,
        'duplicate no-booking refund obligations remain ambiguous for manager review');
    $orphanLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$orphanImport['import_id']])->fetchColumn();
    $login($users['arbiter']);
    $orphanQueue=$service->queue($orgs['mine']);
    $orphanEntry=null;
    foreach($orphanQueue as $queued){if((int)$queued['id']===$orphanLine){$orphanEntry=$queued;break;}}
    disputeCheck($orphanEntry!==null,'no-booking refund statement line is present in manager queue');
    disputeCheck(count($orphanEntry['linkable_refunds']??[])===2,
        'manager sees both exact no-booking refund candidates');
    disputeCheck(array_key_exists('booking_reference',$orphanEntry['linkable_refunds'][0]) && $orphanEntry['linkable_refunds'][0]['booking_reference']===null,
        'no-booking refund candidate keeps a null booking reference');
    disputeCheck($orphanEntry['linkable_refunds'][0]['customer_name']==='Dispute customer',
        'no-booking refund candidate resolves its customer from the payment intent');
    $orphanDecision=$service->decide($orgs['mine'],$orphanLine,'manual_refund_link',null,
        'Verified orphan refund selected after independent review','orphan-refund-bank-proof',null,$obligations[3]);
    disputeCheck($orphanDecision['refund_obligation_id']===$obligations[3],
        'manager can reconcile a paid no-booking refund obligation to its exact bank debit');

    // Exact automatic matches can be corrected by a different manager.
    $autoReference='auto-match-'.$suffix;
    query("INSERT INTO reception_receipts
        (booking_id,method,account_id,amount_irr,transaction_reference,paid_at,actor_id,request_token)
        VALUES(?,'pos',?,44000,?,UTC_TIMESTAMP(),?,?)",
        [$bookings['mine'],$accounts['mine'],$autoReference,$users['manager'],bin2hex(random_bytes(32))]);
    $autoReceipt=(int)$pdo->lastInsertId();
    $receipts['auto-match']=$autoReceipt;
    query("INSERT INTO reception_receipt_reviews(receipt_id,decision,reviewed_by,reason,evidence_reference)
        VALUES(?,'accepted',?,'Independent review','auto-match-proof')",
        [$autoReceipt,$users['reviewer']]);
    $login($users['reviewer']);
    $autoImport=$import->ingest($orgs['mine'],$accounts['mine'],
        "external_id,amount_irr,posted_at,description\n".$autoReference.",44000,2026-12-14 08:00:00,Exact automatic match\n",
        'Automatic match revision fixture');
    $imports[]=$autoImport['import_id'];
    disputeCheck($autoImport['matched']===1,'unique exact statement match is automatic');
    $autoLine=(int)query('SELECT id FROM reception_statement_lines WHERE import_id=?',[$autoImport['import_id']])->fetchColumn();
    $originalMatcher=(int)query('SELECT matched_by FROM reception_statement_lines WHERE id=?',[$autoLine])->fetchColumn();
    $login($users['arbiter']);
    $revisionService=new \Queue\Service\BankStatementMatchRevisionService(new \Queue\Infrastructure\Database($pdo));
    $unlinked=$revisionService->revise($orgs['mine'],$autoLine,null,null,
        'Automatic link was incorrect','review-ticket-001');
    disputeCheck($unlinked['match_status']==='unmatched','manager can safely unlink a wrong automatic match');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_match_revisions
        WHERE statement_line_id=? AND previous_receipt_id=? AND new_receipt_id IS NULL
          AND previous_matched_by=? AND changed_by=?',
        [$autoLine,$autoReceipt,$originalMatcher,$users['arbiter']])->fetchColumn()===1,'unlink stores old match in append-only history');
    // A manually opened dispute decision and a match revision must not
    // remain active for the same statement line at the same time.
    $service->decide($orgs['mine'],$autoLine,'investigate',null,
        'Independent investigation required','dispute-proof-006');
    $conflictingRevision=false;
    try{$revisionService->revise($orgs['mine'],$autoLine,$autoReceipt,null,
        'Attempt while dispute decision is active','review-ticket-006');}
    catch(RuntimeException $e){$conflictingRevision=$e->getCode()===409;}
    disputeCheck($conflictingRevision,'active manual dispute decision blocks a competing match revision');
    $disputeRevisionService=new \\Queue\\Service\\BankStatementDisputeRevisionService(new \\Queue\\Infrastructure\\Database($pdo));
    $disputeRevisionService->reopen($orgs['mine'],$autoLine,
        'Reopen the investigation before correcting the match','dispute-reopen-proof-006');
    $restored=$revisionService->revise($orgs['mine'],$autoLine,$autoReceipt,null,
        'Verified original receipt','review-ticket-002');
    disputeCheck($restored['match_status']==='matched'
        &&(int)query('SELECT receipt_id FROM reception_statement_lines WHERE id=?',[$autoLine])->fetchColumn()===$autoReceipt,
        'manager can restore a verified match after review');
    disputeCheck((int)query('SELECT COUNT(*) FROM reception_statement_match_revisions WHERE statement_line_id=?',
        [$autoLine])->fetchColumn()===2,'each correction is preserved as a separate revision');
    $login($users['reviewer']);
    $uploaderRevision=false;
    try{$revisionService->revise($orgs['mine'],$autoLine,null,null,'Uploader must fail','review-ticket-004');}
    catch(RuntimeException $e){$uploaderRevision=$e->getCode()===403;}
    disputeCheck($uploaderRevision,'statement uploader cannot revise its own imported match');
    $login($users['arbiter']);
    $crossRevision=false;
    try{$revisionService->revise($orgs['other'],$autoLine,null,null,'Cross tenant','review-ticket-005');}
    catch(RuntimeException $e){$crossRevision=$e->getCode()===403;}
    disputeCheck($crossRevision,'match revision cannot cross organization boundaries');
    $badReason=false;
    try{$revisionService->revise($orgs['mine'],$autoLine,null,null,'','review-ticket-003');}
    catch(RuntimeException $e){$badReason=$e->getCode()===422;}
    disputeCheck($badReason,'revision requires a documented reason');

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
        query('DELETE FROM reception_statement_dispute_revisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_match_revisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_dispute_decisions WHERE statement_line_id IN (SELECT id FROM reception_statement_lines WHERE import_id=?)',[$id]);
        query('DELETE FROM reception_statement_lines WHERE import_id=?',[$id]);
        query('DELETE FROM reception_statement_imports WHERE id=?',[$id]);
    }
    foreach($obligations as $id)query('DELETE FROM booking_refund_obligations WHERE id=?',[$id]);
    foreach($payments as $id)query('DELETE FROM booking_payment_intents WHERE id=?',[$id]);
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
