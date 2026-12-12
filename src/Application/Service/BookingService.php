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
            $id = $this->repository->slot($request, $selected);
            if ($this->repository->exists($id, $request->customerId)) {
                \abort(409, 'شما قبلاً این ساعت را رزرو کرده‌اید.');
            }
            if (!$this->repository->reserveCapacity($id)) {
                \abort(409, 'ظرفیت تکمیل شده است.');
            }
            $reference = strtoupper(bin2hex(random_bytes(8)));
            $bookingId = $this->repository->insert($id, $request->customerId, (int)$selected['price_irr'], $reference);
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
