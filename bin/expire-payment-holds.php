<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$rows=query("SELECT id,organization_id FROM booking_payment_intents WHERE status='held' AND expires_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 100")->fetchAll();
foreach($rows as $row){
    db()->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$row['organization_id']]);
        $intent=query("SELECT slot_id,purpose,capacity_reserved FROM booking_payment_intents WHERE id=? AND status='held' AND expires_at<=UTC_TIMESTAMP() FOR UPDATE",[$row['id']])->fetch();
        if($intent){
            if($intent['purpose']==='booking' && (int)$intent['capacity_reserved']===1 && query('UPDATE slots SET booked_count=booked_count-1 WHERE id=? AND booked_count>0',[$intent['slot_id']])->rowCount()!==1)throw new RuntimeException('Owned capacity inconsistency');
            query("UPDATE booking_payment_intents SET status='expired',capacity_reserved=0 WHERE id=?",[$row['id']]);
        }
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Payment hold expiry failed\n");}
}
