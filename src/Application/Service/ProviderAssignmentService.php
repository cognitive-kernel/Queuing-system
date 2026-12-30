<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Repository\ProviderAvailabilityRepository;
use Throwable;

final class ProviderAssignmentService
{
    public function __construct(private readonly Database $db) {}

    public function assign(int $org, int $booking, int $provider, bool $consent=false, int $expectedProvider=0, string $reason=''): void
    {
        $this->assignMany($org, [$booking], $provider, false, $consent, [$booking=>$expectedProvider], $reason);
    }

    /**
     * Atomic referral in a single organization. Consent is required when the
     * assigned provider changes; a new initial assignment does not need it.
     * Each expected provider is compared under the organization lock.
     */
    public function assignMany(int $org, array $bookings, int $provider, bool $group=true, bool $consent=false, array $expectedProviders=[], string $reason=''): void
    {
        $actor=\requireManage($org);
        if (!$bookings || count($bookings)>100) \abort(422,'تعداد نوبت نامعتبر است.');
        foreach ($bookings as $id) {
            if (!is_int($id) || $id<1) \abort(422,'شناسه نوبت نامعتبر است.');
        }
        $bookings=array_values(array_unique($bookings));
        sort($bookings,SORT_NUMERIC);
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            if (!$this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()) {
                \abort(404,'واحد یافت نشد.');
            }
            $policy=$this->db->query('SELECT enabled,allow_single,allow_group,allow_direct FROM organization_referral_policies WHERE organization_id=?',[$org])->fetch();
            if ($group && (!$policy || !$policy['enabled'] || !$policy['allow_group'] || !$policy['allow_direct'])) {
                \abort(403,'ارجاع گروهی مستقیم فعال نیست.');
            }

            $person=$this->db->query('SELECT * FROM service_providers WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',[$provider,$org])->fetch();
            if (!$person) \abort(422,'شخص مجاز در این واحد یافت نشد.');

            $repository=new BookingRepository($this->db);
            $availability=new ProviderAvailabilityRepository($this->db);
            foreach ($bookings as $booking) {
                $b=$this->db->query(
                    "SELECT b.id,b.status,b.service_id,b.fee_irr,b.provider_id,b.customer_id,s.id AS slot_id,s.slot_date,s.start_time,s.end_time,o.name AS unit_name,
                     COALESCE(p.name,o.name) AS company_name
                     FROM bookings b JOIN slots s ON s.id=b.slot_id
                     JOIN organizations o ON o.id=s.organization_id
                     LEFT JOIN organizations p ON p.id=o.parent_id
                     WHERE b.id=? AND s.organization_id=? FOR UPDATE",[$booking,$org]
                )->fetch();
                if (!$b || $b['status']!=='confirmed' || $b['slot_date'].' '.substr($b['start_time'],0,5)<=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i')) {
                    \abort(409,'نوبت قابل تخصیص نیست.');
                }
                if ($this->db->query('SELECT booking_id FROM booking_receptions WHERE booking_id=?',[$booking])->fetchColumn()) {
                    \abort(409,'پذیرش نوبت آغاز شده است.');
                }
                $previous=$this->db->query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn();
                $current=$previous===false ? (int)($b['provider_id']??0) : (int)$previous;
                if ($group && $current===0) \abort(409,'نوبت بدون ارائه‌دهنده قابل ارجاع گروهی نیست.');
                if ($current===$provider) continue;

                // An unresolved payment hold keeps the provider snapshot that
                // was offered to the customer. Do not change the booking's
                // provider while that hold is still reserving capacity.
                // The organization lock serializes this check with new holds.
                $activeHold=$this->db->query(
                    "SELECT id FROM booking_payment_intents
                     WHERE organization_id=? AND customer_id=? AND purpose='booking'
                       AND capacity_reserved=1 AND paid_at IS NULL
                       AND status IN ('held','requesting','awaiting','verifying','review')
                       AND (booking_id=? OR (booking_id IS NULL AND slot_id=?))
                     ORDER BY id FOR UPDATE",
                    [$org,(int)$b['customer_id'],$booking,(int)$b['slot_id']]
                )->fetchColumn();
                if($activeHold!==false) {
                    \abort(409,'پرداخت نوبت هنوز تعیین تکلیف نشده است؛ پس از پایان پرداخت ارائه‌دهنده را تغییر دهید.');
                }

                // Reject stale forms even if the request was submitted twice.
                if (!array_key_exists($booking,$expectedProviders) || (int)$expectedProviders[$booking]!==$current) {
                    \abort(409,'تخصیص ارائه‌دهنده تغییر کرده است. صفحه را تازه‌سازی کنید.');
                }
                if ($current!==0) {
                    if (!$group && (!$policy || !$policy['enabled'] || !$policy['allow_single'] || !$policy['allow_direct'])) {
                        \abort(403,'ارجاع مستقیم تکی در این واحد فعال نیست.');
                    }
                    if (!$consent) \abort(422,'رضایت مشتری برای تغییر ارائه‌دهنده الزامی است.');
                }
                $assignmentReason=self::assignmentReason($reason,$current!==0);
                // Any active queue ticket is bound to the initial provider.
                // Do not silently change its display destination during referral.
                if ($this->db->query("SELECT id FROM queue_tickets WHERE booking_id=? AND status IN ('waiting','called','serving') LIMIT 1",[$booking])->fetchColumn()) {
                    \abort(409,'نوبت در صف فعال است؛ ابتدا وضعیت صف را تعیین تکلیف کنید.');
                }
                // A referred provider must be qualified for the booked service.
                // Until tariff-difference settlement is implemented, preserve
                // the original financial snapshot and reject a changed fee.
                if ($b['service_id']!==null) {
                    $newFee=$this->db->query(
                        'SELECT COALESCE(ps.fee_override_irr,s.fee_irr)
                         FROM provider_services ps JOIN service_types s ON s.id=ps.service_id
                         WHERE ps.provider_id=? AND ps.service_id=?
                           AND ps.active=1 AND s.active=1 AND s.organization_id=?',
                        [$provider,(int)$b['service_id'],$org]
                    )->fetchColumn();
                    if ($newFee===false) \abort(409,'ارائه‌دهنده مقصد برای این خدمت مجاز نیست.');
                    if ((int)$newFee!==(int)$b['fee_irr']) {
                        \abort(409,'تعرفه مقصد متفاوت است؛ ابتدا فرآیند اختلاف تعرفه باید انجام شود.');
                    }
                }
                if (!$availability->available($provider,$booking,$b['slot_date'],$b['start_time'],$b['end_time'])) {
                    \abort(409,'شخص در این زمان ظرفیت آزاد ندارد.');
                }
                $this->db->query(
                    'INSERT INTO booking_provider_assignments
                     (booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,assigned_by,previous_provider_id,reason,customer_consent_recorded)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?)',
                    [$booking,$provider,$person['full_name'],$person['job_title'],$person['location_label'],$b['unit_name'],$b['company_name'],$actor['id'],$current ?: null,$assignmentReason,$current!==0 && $consent ? 1 : 0]
                );
                // The booking's initial provider remains a historical snapshot.
                // All operational consumers must use the latest assignment,
                // including payment/hold detection and queue admission.
                if ($current!==0) {
                    $this->db->query("UPDATE booking_sms_outbox SET superseded_at=UTC_TIMESTAMP() WHERE booking_id=? AND event_type='reassigned' AND status IN ('pending','failed','sending') AND superseded_at IS NULL",[$booking]);
                    $repository->supersedeReminders($booking);
                    $repository->enqueueNotification($booking,'reassigned',$b['slot_date'],$b['start_time']);
                }
                $repository->scheduleReminder($booking);
                \audit('booking.provider_assigned',$org,[
                    'booking'=>$booking,'provider'=>$provider,'previous'=>$current ?: null,
                    'customer_consent_recorded'=>$current!==0 && $consent,
                    'reason'=>$assignmentReason
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    private static function assignmentReason(string $reason,bool $required): ?string
    {
        $reason=trim($reason);
        $length=preg_match_all('/./us',$reason);
        if($length===false||$length>500||($required&&$length<5)||(!$required&&$length>0&&$length<5)) {
            \abort(422,'علت تغییر ارائه‌دهنده باید بین ۵ تا ۵۰۰ نویسه باشد.');
        }
        return $reason===''?null:$reason;
    }

}
