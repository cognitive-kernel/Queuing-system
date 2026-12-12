<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/src/core.php';
require dirname(__DIR__).'/src/services/sms.php';
require dirname(__DIR__).'/src/services/sms/notification.php';
if (smsProvider()==='disabled') exit(0);
for ($i=0;$i<50;$i++) {
    $row=query("SELECT id,mobile,message,attempts FROM booking_sms_outbox WHERE status='pending' AND next_attempt_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 1")->fetch();
    if (!$row) break;
    $id=(int)$row['id'];
    if (query("UPDATE booking_sms_outbox SET status='sending',claimed_at=UTC_TIMESTAMP(),attempts=attempts+1 WHERE id=? AND status='pending'",[$id])->rowCount()!==1) continue;
    try {
        sendBookingNotification($row['mobile'],$row['message'],$id);
        query("UPDATE booking_sms_outbox SET status='sent',claimed_at=NULL,sent_at=UTC_TIMESTAMP() WHERE id=?",[$id]);
    } catch (Throwable $e) {
        query("UPDATE booking_sms_outbox SET status=IF(attempts>=5,'failed','pending'),claimed_at=NULL,next_attempt_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE id=?",[$id]);
        fwrite(STDERR,"SMS attempt failed for queue ID ".$id.PHP_EOL);
    }
}
