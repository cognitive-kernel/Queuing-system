<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core/init.php';
$database=new \Queue\Infrastructure\Database(db());
$repository=new \Queue\Repository\BookingRepository($database);
$rows=query('SELECT r.booking_id,s.organization_id FROM booking_reminders r JOIN bookings b ON b.id=r.booking_id JOIN slots s ON s.id=b.slot_id WHERE r.due_at<=UTC_TIMESTAMP() ORDER BY r.due_at LIMIT 100')->fetchAll();
foreach($rows as $row){
    db()->beginTransaction();
    try{
        $id=(int)$row['booking_id'];
        $repository->lockForMutation((int)$row['organization_id']);
        $booking=$repository->lockForChange($id,(int)$row['organization_id']);
        $due=query('SELECT due_at FROM booking_reminders WHERE booking_id=? AND due_at<=UTC_TIMESTAMP() FOR UPDATE',[$id])->fetchColumn();
        if($due!==false){
            if($booking && $booking['status']==='confirmed' && !$repository->hasProviderAbsence($id) && new DateTimeImmutable($booking['slot_date'].' '.$booking['start_time'],new DateTimeZone('Asia/Tehran'))>new DateTimeImmutable('now')){
                $repository->enqueueNotification($id,'reminder',$booking['slot_date'],$booking['start_time']);
            }
            query('DELETE FROM booking_reminders WHERE booking_id=?',[$id]);
        }
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Reminder processing failed\n");}
}
