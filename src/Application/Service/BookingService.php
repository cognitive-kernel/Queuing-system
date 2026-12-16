<?php
declare(strict_types=1);

namespace Queue\Service;

use Closure;
use Throwable;
use Queue\Domain\BookingRequest;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;

final class BookingService
{
    public static function fromCurrentConnection(): self
    {
        $database = new Database(\db());
        return new self($database, new BookingRepository($database), \availableSlots(...), \audit(...));
    }

    public function __construct(
        private readonly Database $database,
        private readonly BookingRepository $repository,
        private readonly Closure $availability,
        private readonly Closure $audit
    ) {
    }

    public function create(BookingRequest $request): string
    {
        $connection = $this->database->connection();
        $connection->beginTransaction();
        try {
            if (!$this->repository->lockOrganization($request->organizationId)) {
                \abort(404, 'مجموعه فعال پیدا نشد.');
            }
            $selected = null;
            foreach (($this->availability)($request->organizationId, $request->date) as $slot) {
                if ($slot['start'] === $request->time) {
                    $selected = $slot;
                    break;
                }
            }
            if (!$selected || $selected['remaining'] < 1) {
                \abort(409, 'ظرفیت این ساعت تکمیل شده است.');
            }
            $policy=(new \Queue\Repository\BookingPricePolicyRepository($this->database))->forOrganization($request->organizationId);
            $choice=$this->repository->selectedService($request->serviceId,$request->providerId,$request->organizationId);
            if ($choice && (int)$choice['duration_minutes'] !== (int)((\strtotime('1970-01-01 '.$selected['end'].' UTC')-\strtotime('1970-01-01 '.$request->time.' UTC'))/60)) {
                \abort(409,'مدت خدمت با بازه نوبت سازگار نیست.');
            }
            $resourceRepo=new \Queue\Repository\ResourceAvailabilityRepository($this->database);
            if ($choice) {
                $resourceRepo->qualified($request->organizationId,(int)$choice['service_id'],$request->resourceId);
                if ($request->resourceId!==null && !$resourceRepo->available($request->resourceId,0,$request->date,$request->time,$selected['end'])) {
                    \abort(409,'منبع انتخاب‌شده در این زمان ظرفیت ندارد.');
                }
            } elseif ($request->resourceId!==null) {
                \abort(422,'منبع بدون انتخاب خدمت معتبر نیست.');
            }
            $fee=(int)($choice['fee_irr']??$selected['price_irr']);
            $price=\Queue\Domain\BookingPrice::calculate($fee,$fee===0?'free':$policy['mode'],$policy['percent']);
            if($price['payable_irr']>0){
                \abort(503,'پرداخت آنلاین این مجموعه هنوز آماده نیست. ثبت رایگان نوبت پولی مجاز نیست.');
            }
            $id = $this->repository->slot($request, $selected);
            if ($this->repository->exists($id, $request->customerId) || $this->repository->hasActivePayment($id, $request->customerId)) {
                \abort(409, 'شما قبلاً این ساعت را رزرو کرده‌اید.');
            }
            if (!$this->repository->reserveCapacity($id)) {
                \abort(409, 'ظرفیت تکمیل شده است.');
            }
            $reference = strtoupper(bin2hex(random_bytes(8)));
            if ($choice && !(new \Queue\Repository\ProviderAvailabilityRepository($this->database))->available((int)$choice['provider_id'],0,$request->date,$request->time,$selected['end'])) {
                \abort(409,'ارائه‌دهنده در این ساعت ظرفیت ندارد.');
            }
            $bookingId = $this->repository->insert($id, $request->customerId, $price['total_irr'], $reference,$request->serviceId,$request->providerId,$request->resourceId);
            if ($choice) {
                $this->repository->recordProviderAssignment($bookingId,$choice,$request->customerId,$request->organizationId);
            }
            ($this->audit)('booking.created', $request->organizationId, ['ref' => $reference]);
            $this->repository->enqueueNotification($bookingId,'created',$request->date,$request->time);
            $this->repository->scheduleReminder($bookingId);
            $connection->commit();
            return $reference;
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }
}
