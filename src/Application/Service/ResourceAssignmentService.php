<?php
declare(strict_types=1);

namespace Queue\Service;

use Throwable;
use Queue\Infrastructure\Database;
use Queue\Repository\ResourceAvailabilityRepository;

final class ResourceAssignmentService
{
    public function __construct(private readonly Database $db) {}

    public function assign(int $organizationId,int $bookingId,int $resourceId,int $expectedResourceId,string $reason=''): void
    {
        $actor=\requireManage($organizationId,$this->db);
        if($bookingId<1 || $resourceId<1 || $expectedResourceId<0) \abort(422,'اطلاعات تخصیص منبع معتبر نیست.');

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            if(!$this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$organizationId])->fetchColumn()) {
                \abort(404,'واحد یافت نشد.');
            }

            $booking=$this->db->query(
                "SELECT b.id,b.status,b.customer_id,b.service_id,b.resource_id,s.id AS slot_id,
                        s.slot_date,s.start_time,s.end_time
                 FROM bookings b JOIN slots s ON s.id=b.slot_id
                 WHERE b.id=? AND s.organization_id=? FOR UPDATE",
                [$bookingId,$organizationId]
            )->fetch();
            $now=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i');
            if(!$booking || $booking['status']!=='confirmed'
                || $booking['slot_date'].' '.substr($booking['start_time'],0,5)<=$now) {
                \abort(409,'این نوبت دیگر قابل تغییر نیست.');
            }
            if((int)($booking['resource_id']??0)!==$expectedResourceId) {
                \abort(409,'منبع این نوبت هم‌زمان تغییر کرده است؛ فهرست را دوباره بررسی کنید.');
            }
            $previousResourceId=(int)($booking['resource_id']??0);
            if($previousResourceId===$resourceId) {
                $pdo->commit();
                return;
            }
            $assignmentReason=self::assignmentReason($reason,$previousResourceId>0);
            if($this->db->query('SELECT booking_id FROM booking_receptions WHERE booking_id=? FOR UPDATE',[$bookingId])->fetchColumn()) {
                \abort(409,'پذیرش نوبت آغاز شده است؛ تغییر منبع مجاز نیست.');
            }
            if($this->db->query(
                "SELECT id FROM queue_tickets WHERE booking_id=? AND status IN ('waiting','called','serving') LIMIT 1 FOR UPDATE",
                [$bookingId]
            )->fetchColumn()) {
                \abort(409,'نوبت در صف فعال است؛ ابتدا وضعیت صف را تعیین تکلیف کنید.');
            }
            if($booking['service_id']===null) \abort(409,'خدمت این نوبت مشخص نیست؛ تخصیص منبع ممکن نیست.');

            // Unresolved payment holds retain their original resource snapshot.
            // Never mutate an appointment while a booking payment is in flight.
            if($this->db->query(
                "SELECT id FROM booking_payment_intents
                 WHERE organization_id=? AND customer_id=? AND purpose='booking'
                   AND capacity_reserved=1 AND paid_at IS NULL
                   AND status IN ('held','requesting','awaiting','verifying','review')
                   AND (booking_id=? OR (booking_id IS NULL AND slot_id=?))
                 ORDER BY id FOR UPDATE",
                [$organizationId,(int)$booking['customer_id'],$bookingId,(int)$booking['slot_id']]
            )->fetchColumn()) {
                \abort(409,'پرداخت نوبت هنوز تعیین تکلیف نشده است؛ پس از پایان پرداخت منبع را تغییر دهید.');
            }

            $availability=new ResourceAvailabilityRepository($this->db);
            $availability->qualified($organizationId,(int)$booking['service_id'],$resourceId);
            // Lock the selected resource row before checking overlap/capacity.
            if(!$this->db->query(
                'SELECT id FROM bookable_resources WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$resourceId,$organizationId]
            )->fetchColumn()) {
                \abort(409,'منبع انتخاب‌شده فعال یا متعلق به این واحد نیست.');
            }
            if(!$availability->available(
                $resourceId,$bookingId,$booking['slot_date'],$booking['start_time'],$booking['end_time']
            )) {
                \abort(409,'این منبع در زمان نوبت ظرفیت آزاد ندارد یا با نوبت دیگری تداخل دارد.');
            }

            $updated=$this->db->query(
                'UPDATE bookings SET resource_id=? WHERE id=? AND resource_id <=> ?',
                [$resourceId,$bookingId,$booking['resource_id']]
            );
            if($updated->rowCount()!==1) \abort(409,'تخصیص منبع تغییر کرده است؛ دوباره تلاش کنید.');

            $this->db->query(
                'INSERT INTO booking_resource_assignment_history
                 (organization_id,booking_id,previous_resource_id,new_resource_id,changed_by,selection_method,reason)
                 VALUES(?,?,?,?,?,\'manual\',?)',
                [$organizationId,$bookingId,$booking['resource_id'],$resourceId,(int)$actor['id'],$assignmentReason]
            );
            \audit('booking.resource_assigned',$organizationId,[
                'booking'=>$bookingId,
                'previous_resource'=>(int)($booking['resource_id']??0) ?: null,
                'resource'=>$resourceId,
                'selection_method'=>'manual',
                'reason'=>$assignmentReason
            ],$this->db);

            $pdo->commit();
        } catch(Throwable $error) {
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
    private static function assignmentReason(string $reason,bool $required): ?string
    {
        $reason=trim($reason);
        $length=preg_match_all('/./us',$reason);
        if($length===false||$length>500||($required&&$length<5)||(!$required&&$length>0&&$length<5)) {
            \abort(422,'علت تغییر منبع باید بین ۵ تا ۵۰۰ نویسه باشد.');
        }
        return $reason===''?null:$reason;
    }

}
