<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/services/sms.php';
require dirname(__DIR__).'/src/services/sms/notification.php';
require dirname(__DIR__).'/src/repositories/integration-policy.php';
$bookingRepository=new \Queue\Repository\BookingRepository(new \Queue\Infrastructure\Database(db()));
for ($i=0;$i<50;$i++) {
    $row=query("SELECT n.id,n.booking_id,n.event_type,n.mobile,n.message,n.attempts,s.organization_id FROM booking_sms_outbox n JOIN bookings b ON b.id=n.booking_id JOIN slots s ON s.id=b.slot_id WHERE n.status='pending' AND n.superseded_at IS NULL AND n.next_attempt_at<=UTC_TIMESTAMP() ORDER BY n.id LIMIT 1")->fetch();
    if (!$row) break;
    $id=(int)$row['id'];
    if (query("UPDATE booking_sms_outbox SET status='sending',claimed_at=UTC_TIMESTAMP(),attempts=attempts+1 WHERE id=? AND status='pending' AND superseded_at IS NULL",[$id])->rowCount()!==1) continue;
    $dispatchStarted=false;
    try {
        if ($row['event_type']==='reminder' && $bookingRepository->hasProviderAbsence((int)$row['booking_id'])) {
            query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP(),status='failed',claimed_at=NULL WHERE id=? AND status='sending'",[$id]);
            continue;
        }
        $integration=effectiveIntegration((int)$row['organization_id'],'sms');
        if ($integration['provider']==='disabled') throw new RuntimeException('Tenant SMS unavailable');
        // A cancellation or reschedule may invalidate a notification while
        // integration credentials are being loaded. Check both the queue
        // marker and the booking state immediately before provider dispatch.
        $notice=query(
            "SELECT n.superseded_at,b.status AS booking_status FROM booking_sms_outbox n
             JOIN bookings b ON b.id=n.booking_id WHERE n.id=?",[$id]
        )->fetch();
        if (!$notice || $notice['superseded_at']!==null ||
            ($row['event_type']!=='cancel' && $notice['booking_status']!=='confirmed') ||
            ($row['event_type']==='cancel' && $notice['booking_status']!=='cancelled')) {
            query("UPDATE booking_sms_outbox SET superseded_at=COALESCE(superseded_at,UTC_TIMESTAMP()),status='failed',claimed_at=NULL WHERE id=? AND status='sending'",[$id]);
            continue;
        }
        $dispatchStarted=true;
        sendBookingNotification($row['mobile'],$row['message'],$id,$integration);
        query("UPDATE booking_sms_outbox SET status='sent',claimed_at=NULL,sent_at=UTC_TIMESTAMP() WHERE id=? AND status='sending'",[$id]);
    } catch (Throwable $e) {
        if (!$dispatchStarted) {
            // A booking mutation may supersede this notice after claim.
            // Never requeue obsolete content on a pre-dispatch failure.
            query("UPDATE booking_sms_outbox
                   SET status=IF(superseded_at IS NOT NULL OR attempts>=5,'failed','pending'),
                       claimed_at=NULL,
                       next_attempt_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)
                   WHERE id=? AND status='sending'",[$id]);
        }
        // Ambiguous dispatch outcomes remain claimed for reconciliation.
        fwrite(STDERR,"SMS attempt failed for queue ID ".$id.PHP_EOL);
    }
}
