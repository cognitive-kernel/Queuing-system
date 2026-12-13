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

    public function change(int $org, int $id, string $action, string $date = '', string $time = '', ?int $customer = null): void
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
            if (!$booking || $booking['status'] !== 'confirmed' || ($booking['slot_date'].' '.substr($booking['start_time'],0,5)) <= date('Y-m-d H:i')) {
                \abort(409, 'نوبت قابل تغییر نیست.');
            }
            if ($this->database->query('SELECT booking_id FROM booking_receptions WHERE booking_id=?',[$id])->fetchColumn()) {
                \abort(409, 'پذیرش نوبت آغاز شده است.');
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
                if ((int)$selected['price_irr'] !== (int)$booking['fee_irr']) {
                    \abort(409, 'تعرفه مقصد متفاوت است. انتقال بدون تعیین تکلیف اختلاف مبلغ مجاز نیست.');
                }
                $person = $this->database->query(
                    'SELECT p.id,p.active FROM booking_provider_assignments a JOIN service_providers p ON p.id=a.provider_id
                     WHERE a.booking_id=? AND p.organization_id=? ORDER BY a.id DESC LIMIT 1 FOR UPDATE',
                    [$id, $org]
                )->fetch();
                if ($person && (!$person['active'] || !(new \Queue\Repository\ProviderAvailabilityRepository($this->database))
                    ->available((int)$person['id'], $id, $date, $time.':00', $selected['end'].':00'))) {
                    \abort(409, 'ارائه‌دهنده در زمان مقصد ظرفیت آزاد ندارد.');
                }
                $new = $this->repository->slot($request,$selected);
                if ($new === $old || $this->repository->exists($new,$request->customerId) || $this->repository->hasActivePayment($new,$request->customerId) || !$this->repository->reserveCapacity($new)) {
                    \abort(409, 'زمان جدید قابل رزرو نیست.');
                }
                $this->repository->move($id,$new);
            }
            if (!$this->repository->releaseCapacity($old)) {
                \abort(409, 'عدم تطابق ظرفیت');
            }
            ($this->audit)($customer === null ? 'manager.booking.'.$action : 'booking.cancelled', $org, ['booking'=>$id,'old_slot'=>$old,'new_slot'=>$new]);
            $this->repository->supersedeReminders($id);
            if ($customer === null) {
                $this->repository->enqueueNotification($id,$action,$date,$time);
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
