<?php
declare(strict_types=1);

namespace Queue\Service;

use Closure;
use Throwable;
use Queue\Domain\BookingRequest;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;

final class BookingMutationService
{
    public function __construct(
        private readonly Database $database,
        private readonly BookingRepository $repository,
        private readonly Closure $availability,
        private readonly Closure $audit
    ) {
    }

    public function cancelCustomerBooking(int $id, int $customerId): void
    {
        $this->change(0, $id, 'cancel', customer: $customerId);
    }

    public function change(int $org, int $id, string $action, string $date = '', string $time = '', ?int $customer = null, bool $customerConsentRecorded = false): void
    {
        if (!in_array($action, ['cancel','move'], true) || ($customer !== null && $action !== 'cancel')) {
            \abort(422, 'عملیات نامعتبر');
        }
        $connection = $this->database->connection();
        $connection->beginTransaction();
        try {
            if ($customer !== null) {
                $org = $this->repository->organizationForCustomer($id, $customer);
            }
            if (!$org || !$this->repository->lockForMutation($org)) {
                \abort(409, 'نوبت قابل تغییر نیست.');
            }
            $booking = $this->repository->lockForChange($id, $org, $customer);
            $tehranNow=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i');
            if (!$booking || $booking['status'] !== 'confirmed' || ($booking['slot_date'].' '.substr($booking['start_time'],0,5)) <= $tehranNow) {
                \abort(409, 'نوبت قابل تغییر نیست.');
            }
            if ($this->database->query('SELECT booking_id FROM booking_receptions WHERE booking_id=?',[$id])->fetchColumn()) {
                \abort(409, 'پذیرش نوبت آغاز شده است.');
            }
            // A pending booking payment may still complete against the original
            // slot/provider snapshot. Moving or cancelling the booking before
            // that outcome is known can detach the bank callback from capacity.
            // Check both linked holds and legacy pre-booking holds on this slot.
            $activeHold=$this->database->query(
                "SELECT id FROM booking_payment_intents
                 WHERE organization_id=? AND customer_id=? AND purpose='booking'
                   AND capacity_reserved=1 AND paid_at IS NULL
                   AND status IN ('held','requesting','awaiting','verifying','review')
                   AND (booking_id=? OR (booking_id IS NULL AND slot_id=?))
                 ORDER BY id FOR UPDATE",
                [$org,(int)$booking['customer_id'],$id,(int)$booking['slot_id']]
            )->fetchColumn();
            if($activeHold!==false) {
                \abort(409,'پرداخت نوبت هنوز تعیین تکلیف نشده است؛ پس از پایان پرداخت، نوبت را جابه‌جا یا لغو کنید.');
            }
            // The latest assignment remains valid during a same-unit time move;
            // availability will be checked against the destination interval.
            $assignedProvider=0;
            $providerRematch=null;
            if ($action === 'move') {
                $latest=$this->database->query(
                    'SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',
                    [$id]
                )->fetchColumn();
                // Assignment history is authoritative; legacy bookings without
                // history retain their original provider snapshot.
                $assignedProvider=$latest===false
                    ? (int)($booking['provider_id']??0)
                    : (int)$latest;
            }
            // No implicit migration of monetary receipts or discounts.
            if ($action === 'move' && $this->database->query(
                'SELECT id FROM reception_receipts WHERE booking_id=? LIMIT 1',[$id]
            )->fetchColumn()) {
                \abort(409,'دریافت ثبت‌شده نیازمند بررسی مالی پیش از جابه‌جایی است.');
            }
            if ($action === 'move' && $this->database->query(
                'SELECT id FROM reception_discounts WHERE booking_id=? LIMIT 1',[$id]
            )->fetchColumn()) {
                \abort(409,'تخفیف ثبت‌شده نیازمند بررسی مالی پیش از جابه‌جایی است.');
            }
            // Verified bank proofs are immutable. Migration 045 permits
            // multiple installments. Move only verified payments without
            // refund records; never silently reassign ambiguous money.
            if ($action === 'move') {
                $payments=$this->database->query(
                    "SELECT id,status,total_irr,payable_irr,booking_id,slot_id,
                            paid_at,provider_reference,customer_id,organization_id
                     FROM booking_payment_intents
                     WHERE booking_id=? ORDER BY id FOR UPDATE",[$id]
                )->fetchAll();
                $totalPaid=0;
                foreach ($payments as $payment) {
                    if ($payment['status']!=='paid' ||
                        $payment['paid_at']===null ||
                        $payment['provider_reference']===null ||
                        (int)$payment['booking_id']!==$id ||
                        (int)$payment['customer_id']!==(int)$booking['customer_id'] ||
                        (int)$payment['organization_id']!==$org ||
                        (int)$payment['payable_irr']<1) {
                        \abort(409,'وضعیت مالی نوبت برای انتقال امن تایید نشده است.');
                    }
                    if ($this->database->query(
                        'SELECT id FROM booking_payment_refunds WHERE payment_id=? LIMIT 1',
                        [$payment['id']]
                    )->fetchColumn()!==false) {
                        \abort(409,'نوبت دارای استرداد است؛ ابتدا مغایرت مالی تعیین تکلیف شود.');
                    }
                    $totalPaid+=(int)$payment['payable_irr'];
                    if ($totalPaid>(int)$booking['fee_irr']) {
                        \abort(409,'مجموع پرداخت‌ها از تعرفه ثبت‌شده بیشتر است.');
                    }
                }
            }
            // Cancellation creates an explicit refund obligation for every
            // verified installment that has not already been refunded. This
            // records money owed only; it never claims an external transfer.
            if ($action === 'cancel') {
                $paymentsToRefund = $this->database->query(
                    "SELECT id,customer_id,payable_irr,status,paid_at,provider_reference
                     FROM booking_payment_intents
                     WHERE booking_id=?
                       AND (status='paid' OR (status='review' AND paid_at IS NOT NULL AND provider_reference IS NOT NULL))
                     ORDER BY id FOR UPDATE",
                    [$id]
                )->fetchAll();
                foreach ($paymentsToRefund as $payment) {
                    $alreadyRefunded = (int)$this->database->query(
                        'SELECT COALESCE(SUM(amount_irr),0) FROM booking_payment_refunds WHERE payment_id=?',
                        [(int)$payment['id']]
                    )->fetchColumn();
                    $pendingObligations = (int)$this->database->query(
                        "SELECT COALESCE(SUM(amount_irr),0)
                         FROM booking_refund_obligations
                         WHERE payment_id=? AND status IN ('awaiting_bank_details','ready_for_payment')",
                        [(int)$payment['id']]
                    )->fetchColumn();
                    $remaining = (int)$payment['payable_irr'] - $alreadyRefunded - $pendingObligations;
                    if ($remaining < 0) {
                        \abort(409, 'مجموع استردادهای ثبت‌شده و در انتظار از مبلغ پرداخت بیشتر است.');
                    }
                    if ($remaining === 0) {
                        continue;
                    }
                    $this->database->query(
                        "INSERT INTO booking_refund_obligations
                         (payment_id,booking_id,organization_id,amount_irr,reason,status)
                         VALUES(?,?,?,?,'booking_cancellation',
                           IF(EXISTS(
                             SELECT 1 FROM customer_refund_bank_accounts
                             WHERE customer_id=? AND organization_id=?
                           ),'ready_for_payment','awaiting_bank_details'))",
                        [(int)$payment['id'],$id,$org,$remaining,(int)$payment['customer_id'],$org]
                    );
                }
            }
            // Active queue tickets cannot be detached from a live display.
            if ($this->database->query(
                "SELECT id FROM queue_tickets WHERE booking_id=? AND status IN ('waiting','called','serving') LIMIT 1",
                [$id]
            )->fetchColumn()) {
                \abort(409,'نوبت در صف فعال است؛ ابتدا وضعیت صف را تعیین تکلیف کنید.');
            }
            $old = (int)$booking['slot_id'];
            $new = null;
            if ($action === 'cancel') {
                $this->repository->cancel($id);
            } else {
                $request = new BookingRequest($org, (int)$booking['customer_id'], $date, $time);
                $selected = null;
                foreach (($this->availability)($org,$date) as $slot) {
                    if ($slot['start'] === $time) {
                        $selected = $slot;
                        break;
                    }
                }
                if (!$selected || $selected['remaining'] < 1) {
                    \abort(409, 'زمان جدید ظرفیت ندارد.');
                }
                // Validate the interval even for unassigned/legacy bookings.
                // Do not trust a fabricated or stale availability callback.
                if (!isset($selected['end']) || !is_string($selected['end'])
                    || !\validTime($selected['end'])
                    || \toSeconds($selected['end'])<=\toSeconds($time)
                    || !isset($selected['capacity'],$selected['price_irr'])
                    || (int)$selected['capacity']<1) {
                    \abort(409,'بازه مقصد معتبر نیست.');
                }
                // A verified payment cannot be moved to a different
                // duration or, for legacy bookings without service, a
                // different stored slot tariff. Never rewrite a bank proof.
                if ($payments) {
                    if ($booking['service_id']===null && (int)$selected['price_irr']!==(int)$booking['fee_irr']) {
                        \abort(409,'تعرفه نوبت بدون خدمت تغییر کرده است.');
                    }
                    $oldDuration=(int)$this->database->query(
                        'SELECT TIME_TO_SEC(TIMEDIFF(end_time,start_time)) FROM slots WHERE id=?',
                        [(int)$booking['slot_id']]
                    )->fetchColumn();
                    $newDuration=\toSeconds($selected['end'])-\toSeconds($time);
                    if ($newDuration!==$oldDuration) {
                        \abort(409,'مدت نوبت پرداخت‌شده تغییر کرده است.');
                    }
                }
                if ($assignedProvider > 0) {
                    if ($booking['service_id'] !== null) {
                        $eligible=$this->repository->selectedService(
                            (int)$booking['service_id'],$assignedProvider,$org
                        );
                        $duration=intdiv(\toSeconds($selected['end'])-\toSeconds($time),60);
                        if (!$eligible || (int)$eligible['duration_minutes']!==$duration) {
                            \abort(409,'مدت یا صلاحیت خدمت در زمان مقصد معتبر نیست.');
                        }
                        if ((int)$eligible['fee_irr']!==(int)$booking['fee_irr']) {
                            \abort(409,'تعرفه تغییر کرده است؛ ابتدا اختلاف مالی تعیین تکلیف شود.');
                        }
                    }
                    $providerAvailability=new \Queue\Repository\ProviderAvailabilityRepository($this->database);
                    if (!$providerAvailability->available(
                        $assignedProvider,$id,$date,$time,$selected['end']
                    )) {
                        if (!$customerConsentRecorded || $booking['service_id'] === null) {
                            \abort(409,'ارائه‌دهنده قبلی در زمان مقصد آزاد نیست؛ برای جایگزینی خودکار باید رضایت مشتری ثبت شده باشد.');
                        }
                        $previousProvider=$assignedProvider;
                        $providerRematch=(new \Queue\Service\CrossUnitProviderSelector($this->database))->select(
                            $org,(int)$booking['service_id'],$date,$time,$selected['end'],$id,null,(int)$booking['fee_irr']
                        );
                        $assignedProvider=(int)$providerRematch['provider_id'];
                    }
                }
                $resourceId=$booking['resource_id']===null?null:(int)$booking['resource_id'];
                $resourceChanged=false;
                if ($booking['service_id']!==null) {
                    $resources=new \Queue\Repository\ResourceAvailabilityRepository($this->database);
                    if ($resources->requiresResource($org,(int)$booking['service_id'])) {
                        // Keep the current resource when it remains valid; otherwise
                        // automatically select the first qualified resource with capacity.
                        $choices=$resources->choices($org,(int)$booking['service_id'],$id,$date,$time,$selected['end']);
                        $chosen=null;
                        foreach($choices as $choice) {
                            if((int)$choice['id']===$resourceId) {
                                $chosen=$choice;
                                break;
                            }
                        }
                        if($chosen===null && $choices) $chosen=$choices[0];
                        if($chosen===null) \abort(409,'برای زمان مقصد منبع واجد شرایط و آزادی وجود ندارد.');
                        $nextResourceId=(int)$chosen['id'];
                        $resourceChanged=$nextResourceId!==$resourceId;
                        $resourceId=$nextResourceId;
                    } elseif($resourceId!==null) {
                        $resources->qualified($org,(int)$booking['service_id'],$resourceId);
                        if(!$resources->available($resourceId,$id,$date,$time,$selected['end'])) {
                            \abort(409,'منبع نوبت در زمان مقصد ظرفیت ندارد.');
                        }
                    }
                } elseif($resourceId!==null) {
                    \abort(409,'سابقه خدمت این منبع ناقص است.');
                }
                $new = $this->repository->slot($request,$selected);
                if ($new === $old || $this->repository->exists($new,$request->customerId) || $this->repository->hasActivePayment($new,$request->customerId) || !$this->repository->reserveCapacity($new)) {
                    \abort(409, 'زمان جدید قابل رزرو نیست.');
                }
                $this->repository->move($id,$new,$resourceId);
                $actor=\currentUser();
                if (!$actor || !isset($actor['id'])) \abort(403,'کاربر مجاز یافت نشد.');
                if($providerRematch!==null) {
                    $unit=$this->database->query(
                        'SELECT o.name AS unit_name,COALESCE(parent.name,o.name) AS company_name
                         FROM organizations o LEFT JOIN organizations parent ON parent.id=o.parent_id
                         WHERE o.id=?',[$org]
                    )->fetch();
                    if(!$unit) \abort(409,'واحد برای ثبت سابقه تخصیص پیدا نشد.');
                    $this->database->query(
                        'INSERT INTO booking_provider_assignments
                         (booking_id,provider_id,provider_name,provider_title,location_label,unit_name,company_name,
                          assigned_by,previous_provider_id,reason,customer_consent_recorded)
                         VALUES(?,?,?,?,?,?,?,?,?,?,1)',
                        [$id,$assignedProvider,$providerRematch['provider_name'],$providerRematch['job_title'],
                         $providerRematch['location_label'],$unit['unit_name'],$unit['company_name'],(int)$actor['id'],
                         $previousProvider,'جایگزینی خودکار هنگام جابه‌جایی با رضایت مشتری']
                    );
                    ($this->audit)('booking.provider_auto_rematched_on_move',$org,[
                        'booking'=>$id,'previous_provider'=>$previousProvider,'provider'=>$assignedProvider,
                        'customer_consent_recorded'=>true
                    ]);
                }
                if($resourceChanged) {
                    $this->database->query(
                        'INSERT INTO booking_resource_assignment_history
                         (organization_id,booking_id,previous_resource_id,new_resource_id,changed_by,selection_method,reason)
                         VALUES(?,?,?,?,?,\'automatic\',?)',
                        [$org,$id,$booking['resource_id'],$resourceId,(int)$actor['id'],'تخصیص خودکار منبع هنگام جابه‌جایی نوبت']
                    );
                }
                $this->database->query(
                    'INSERT INTO booking_move_history(organization_id,booking_id,old_slot_id,new_slot_id,provider_id,changed_by,changed_at)
                     VALUES(?,?,?,?,?,?,UTC_TIMESTAMP())',
                    [$org,$id,$old,$new,$assignedProvider?:null,(int)$actor['id']]
                );
            }
            if (!$this->repository->releaseCapacity($old)) {
                \abort(409, 'عدم تطابق ظرفیت');
            }
            // A cancellation or move invalidates all unsent messages that
            // describe the previous appointment. Already delivered SMS remain
            // immutable; the worker must ignore superseded_at rows.
            $this->repository->supersedeAppointmentNotifications($id);
            ($this->audit)($customer === null ? 'manager.booking.'.$action : 'booking.cancelled', $org, ['booking'=>$id,'old_slot'=>$old,'new_slot'=>$new]);
            $this->repository->supersedeReminders($id);
            if ($customer === null) {
                // An unchanged or cancelled booking has no destination date/time
                // in the request; always capture the actual stored appointment.
                $notifyDate=$action==='cancel' ? $booking['slot_date'] : $date;
                $notifyTime=$action==='cancel' ? substr($booking['start_time'],0,5) : $time;
                $this->repository->enqueueNotification($id,$action,$notifyDate,$notifyTime);
            }
            $this->repository->scheduleReminder($id);
            $connection->commit();
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }
}
