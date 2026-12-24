<?php
declare(strict_types=1);

namespace Queue\Service;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Queue\Domain\BookingRequest;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Repository\ProviderAvailabilityRepository;
use Queue\Repository\ResourceAvailabilityRepository;
use Queue\Repository\SchedulingPolicyRepository;
use Throwable;

/**
 * Moves a confirmed booking between units without rewriting original payment
 * intents. The caller supplies the same availability read model used by booking.
 */
final class CrossUnitBookingTransferService
{
    public function __construct(
        private readonly Database $db,
        private readonly Closure $availability,
        private readonly Closure $audit
    ) {
    }

    /**
     * A null date/time asks the service to choose the earliest suitable slot
     * within the destination unit's configured scheduling horizon. Supplying both values makes the slot choice manual.
     *
     * @return array<string,mixed>
     */
    public function transfer(
        int $sourceOrganization,
        int $bookingId,
        int $destinationOrganization,
        ?string $date = null,
        ?string $time = null,
        ?int $manualProvider = null,
        ?int $manualResource = null
    ): array {
        if ($sourceOrganization < 1 || $bookingId < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization
            || (($date === null) !== ($time === null))
            || ($date !== null && !\Queue\Validation\Appointment::date($date))
            || ($time !== null && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time))
            || ($manualProvider !== null && $manualProvider < 1)
            || ($manualResource !== null && $manualResource < 1)) {
            \abort(422, 'اطلاعات انتقال نوبت معتبر نیست.');
        }

        $actor = \requireManage($sourceOrganization, $this->db);
        \requireManage($destinationOrganization, $this->db);
        $actorId = (int)($actor['id'] ?? 0);
        if ($actorId < 1) {
            \abort(403, 'کاربر مجاز یافت نشد.');
        }

        $connection = $this->db->connection();
        $connection->beginTransaction();
        try {
            $this->lockOrganizations($sourceOrganization, $destinationOrganization);
            $booking = $this->db->query(
                'SELECT b.*,s.organization_id AS source_organization_id,
                        s.slot_date,s.start_time,s.end_time,s.id AS source_slot_id
                 FROM bookings b
                 JOIN slots s ON s.id=b.slot_id
                 WHERE b.id=? AND s.organization_id=?
                 FOR UPDATE',
                [$bookingId, $sourceOrganization]
            )->fetch();

            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran'));
            if (!$booking || $booking['status'] !== 'confirmed'
                || new DateTimeImmutable(
                    $booking['slot_date'].' '.$booking['start_time'],
                    new DateTimeZone('Asia/Tehran')
                ) <= $now) {
                \abort(409, 'این نوبت قابل انتقال نیست یا زمان آن گذشته است.');
            }
            if ($booking['service_id'] === null) {
                \abort(409, 'برای انتقال این نوبت ابتدا خدمت مبدأ باید مشخص شود.');
            }
            if ($this->db->query(
                'SELECT booking_id FROM booking_receptions WHERE booking_id=? LIMIT 1',
                [$bookingId]
            )->fetchColumn() !== false) {
                \abort(409, 'پذیرش نوبت آغاز شده و امکان انتقال آن وجود ندارد.');
            }
            if ($this->db->query(
                "SELECT id FROM queue_tickets
                 WHERE booking_id=? AND status IN ('waiting','called','serving') LIMIT 1",
                [$bookingId]
            )->fetchColumn() !== false) {
                \abort(409, 'نوبت در صف فعال است و ابتدا باید وضعیت صف تعیین تکلیف شود.');
            }
            if ($this->db->query(
                'SELECT id FROM reception_receipts WHERE booking_id=? LIMIT 1',
                [$bookingId]
            )->fetchColumn() !== false || $this->db->query(
                'SELECT id FROM reception_discounts WHERE booking_id=? LIMIT 1',
                [$bookingId]
            )->fetchColumn() !== false) {
                \abort(409, 'دریافت یا تخفیف ثبت‌شده نیازمند بررسی مالی پیش از انتقال است.');
            }

            $payments = $this->db->query(
                'SELECT i.id,i.status,i.payable_irr,i.booking_id,i.slot_id,i.customer_id,
                        i.organization_id,i.paid_at,i.provider_reference,
                        s.organization_id AS payment_slot_organization_id
                 FROM booking_payment_intents i
                 JOIN slots s ON s.id=i.slot_id
                 WHERE i.booking_id=? ORDER BY i.id FOR UPDATE',
                [$bookingId]
            )->fetchAll();
            $financialOrganizations = [$sourceOrganization => true];
            $previousTransfers = $this->db->query(
                'SELECT source_organization_id,destination_organization_id
                 FROM booking_cross_unit_transfer_history WHERE booking_id=?',
                [$bookingId]
            )->fetchAll();
            foreach ($previousTransfers as $previousTransfer) {
                $financialOrganizations[(int)$previousTransfer['source_organization_id']] = true;
                $financialOrganizations[(int)$previousTransfer['destination_organization_id']] = true;
            }
            $verifiedPaid = 0;
            foreach ($payments as $payment) {
                $paymentOrganization = (int)$payment['organization_id'];
                if ($payment['status'] !== 'paid'
                    || $payment['paid_at'] === null
                    || $payment['provider_reference'] === null
                    || (int)$payment['booking_id'] !== $bookingId
                    || (int)$payment['customer_id'] !== (int)$booking['customer_id']
                    || !isset($financialOrganizations[$paymentOrganization])
                    || (int)$payment['payment_slot_organization_id'] !== $paymentOrganization
                    || (int)$payment['payable_irr'] < 1) {
                    \abort(409, 'وضعیت یکی از پرداخت‌های نوبت برای انتقال امن تأیید نشده است.');
                }
                if ($this->db->query(
                    'SELECT id FROM booking_payment_refunds WHERE payment_id=? LIMIT 1',
                    [(int)$payment['id']]
                )->fetchColumn() !== false) {
                    \abort(409, 'نوبت دارای سابقه استرداد است؛ ابتدا مغایرت مالی تعیین تکلیف شود.');
                }
                $verifiedPaid += (int)$payment['payable_irr'];
            }
            if ($verifiedPaid > (int)$booking['fee_irr']) {
                \abort(409, 'مجموع پرداخت‌های تأییدشده از تعرفه مبدأ بیشتر است.');
            }
            if ($this->db->query(
                "SELECT id FROM booking_refund_obligations
                 WHERE booking_id=? AND status<>'cancelled' LIMIT 1",
                [$bookingId]
            )->fetchColumn() !== false) {
                \abort(409, 'این نوبت تعهد استرداد تعیین‌تکلیف‌نشده دارد.');
            }
            if ($this->db->query(
                "SELECT id FROM booking_payment_intents
                 WHERE slot_id=? AND customer_id=? AND booking_id IS NULL
                   AND status IN ('held','requesting','awaiting','verifying','review')
                 LIMIT 1",
                [(int)$booking['source_slot_id'], (int)$booking['customer_id']]
            )->fetchColumn() !== false) {
                \abort(409, 'پرداخت باز مربوط به زمان مبدأ باید ابتدا تعیین تکلیف شود.');
            }

            $match = (new CrossUnitServiceMatcher($this->db))->resolve(
                $sourceOrganization,
                (int)$booking['service_id'],
                $destinationOrganization
            );
            if ($match['status'] !== 'matched' || !is_array($match['destination'])) {
                \abort(409, $match['status'] === 'ambiguous'
                    ? 'تطبیق خدمت مقصد مبهم است؛ مدیر باید نگاشت خدمت را مشخص کند.'
                    : 'خدمت متناظر در واحد مقصد پیدا نشد؛ مدیر باید نگاشت خدمت را ثبت کند.');
            }
            $destinationService = (int)$match['destination']['service_id'];
            $duration = (int)$match['destination']['duration_minutes'];
            if ($duration < 1) {
                \abort(409, 'مدت خدمت مقصد معتبر نیست.');
            }

            [$destinationDate, $destinationTime, $slot, $provider, $resourceId, $resourceMethod]
                = $this->selectDestination(
                    $destinationOrganization,
                    $destinationService,
                    $duration,
                    $bookingId,
                    (int)$booking['customer_id'],
                    $date,
                    $time,
                    $manualProvider,
                    $manualResource,
                    $now
                );

            $destinationFee = (int)$provider['fee_irr'];
            if ($destinationFee < 0) {
                \abort(409, 'تعرفه خدمت مقصد معتبر نیست.');
            }

            $repository = new BookingRepository($this->db);
            $request = new BookingRequest(
                $destinationOrganization,
                (int)$booking['customer_id'],
                $destinationDate,
                $destinationTime
            );
            $destinationSlotId = $repository->slot($request, $slot);
            if ($repository->exists($destinationSlotId, (int)$booking['customer_id'])
                || $repository->hasActivePayment($destinationSlotId, (int)$booking['customer_id'])
                || !$repository->reserveCapacity($destinationSlotId)) {
                \abort(409, 'ظرفیت زمان مقصد هم‌زمان تغییر کرده است؛ زمان دیگری انتخاب کنید.');
            }

            $oldProvider = $this->db->query(
                'SELECT provider_id FROM booking_provider_assignments
                 WHERE booking_id=? ORDER BY id DESC LIMIT 1',
                [$bookingId]
            )->fetchColumn();
            $oldProviderId = $oldProvider === false
                ? (int)($booking['provider_id'] ?? 0)
                : (int)$oldProvider;

            $this->db->query(
                'UPDATE bookings
                 SET slot_id=?,service_id=?,provider_id=?,resource_id=?,fee_irr=?
                 WHERE id=? AND status=\'confirmed\'',
                [
                    $destinationSlotId,
                    $destinationService,
                    (int)$provider['provider_id'],
                    $resourceId,
                    $destinationFee,
                    $bookingId,
                ]
            );
            $repository->recordProviderAssignment(
                $bookingId,
                [
                    'provider_id' => (int)$provider['provider_id'],
                    'full_name' => (string)$provider['provider_name'],
                    'job_title' => (string)$provider['job_title'],
                    'location_label' => (string)$provider['location_label'],
                ],
                $actorId,
                $destinationOrganization
            );

            $difference = $destinationFee - (int)$booking['fee_irr'];
            $topUpRequired = max(0, $destinationFee - $verifiedPaid);
            $refundRequired = max(0, $verifiedPaid - $destinationFee);
            if ($refundRequired > 0) {
                $remaining = $refundRequired;
                foreach ($payments as $payment) {
                    $paymentOrganization = (int)$payment['organization_id'];
                    if ($remaining < 1) {
                        break;
                    }
                    $amount = min($remaining, (int)$payment['payable_irr']);
                    if ($amount < 1) {
                        continue;
                    }
                    $this->db->query(
                        "INSERT INTO booking_refund_obligations
                         (payment_id,booking_id,organization_id,amount_irr,reason,status)
                         VALUES(?,?,?,?,'cross_unit_tariff_difference',
                           IF(EXISTS(
                             SELECT 1 FROM customer_refund_bank_accounts
                             WHERE customer_id=? AND organization_id=?
                           ),'ready_for_payment','awaiting_bank_details'))",
                        [
                            (int)$payment['id'],
                            $bookingId,
                            $paymentOrganization,
                            $amount,
                            (int)$booking['customer_id'],
                            $paymentOrganization,
                        ]
                    );
                    $remaining -= $amount;
                }
                if ($remaining !== 0) {
                    \abort(409, 'اختلاف مبلغ قابل استرداد به پرداخت‌های اصلی تخصیص‌پذیر نیست.');
                }
            }

            $transferReference = bin2hex(random_bytes(32));
            $this->db->query(
                'INSERT INTO booking_cross_unit_transfer_history
                 (transfer_reference,booking_id,source_organization_id,destination_organization_id,
                  source_slot_id,destination_slot_id,source_service_id,destination_service_id,
                  source_provider_id,destination_provider_id,source_resource_id,destination_resource_id,
                  source_fee_irr,destination_fee_irr,tariff_difference_irr,verified_paid_irr,
                  top_up_required_irr,refund_required_irr,service_match_method,
                  provider_selection_method,resource_selection_method,changed_by)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $transferReference,
                    $bookingId,
                    $sourceOrganization,
                    $destinationOrganization,
                    (int)$booking['source_slot_id'],
                    $destinationSlotId,
                    (int)$booking['service_id'],
                    $destinationService,
                    $oldProviderId > 0 ? $oldProviderId : null,
                    (int)$provider['provider_id'],
                    $booking['resource_id'] === null ? null : (int)$booking['resource_id'],
                    $resourceId,
                    (int)$booking['fee_irr'],
                    $destinationFee,
                    $difference,
                    $verifiedPaid,
                    $topUpRequired,
                    $refundRequired,
                    (string)$match['method'],
                    (string)$provider['selection_method'],
                    $resourceMethod,
                    $actorId,
                ]
            );

            if (!$repository->releaseCapacity((int)$booking['source_slot_id'])) {
                \abort(409, 'ظرفیت زمان مبدأ با اطلاعات رزرو هم‌خوانی ندارد.');
            }
            $repository->supersedeAppointmentNotifications($bookingId);
            $repository->supersedeReminders($bookingId);
            $repository->enqueueNotification($bookingId, 'move', $destinationDate, $destinationTime);
            $repository->scheduleReminder($bookingId);

            ($this->audit)('booking.transferred_cross_unit', $sourceOrganization, [
                'booking' => $bookingId,
                'transfer' => $transferReference,
                'destination_organization' => $destinationOrganization,
                'destination_slot' => $destinationSlotId,
                'tariff_difference_irr' => $difference,
            ]);
            ($this->audit)('booking.received_cross_unit', $destinationOrganization, [
                'booking' => $bookingId,
                'transfer' => $transferReference,
                'source_organization' => $sourceOrganization,
            ]);

            $connection->commit();
            return [
                'transfer_reference' => $transferReference,
                'booking_id' => $bookingId,
                'destination_organization_id' => $destinationOrganization,
                'destination_date' => $destinationDate,
                'destination_time' => $destinationTime,
                'destination_provider_id' => (int)$provider['provider_id'],
                'destination_resource_id' => $resourceId,
                'destination_fee_irr' => $destinationFee,
                'top_up_required_irr' => $topUpRequired,
                'refund_required_irr' => $refundRequired,
                'service_match_method' => $match['method'],
                'provider_selection_method' => $provider['selection_method'],
                'resource_selection_method' => $resourceMethod,
            ];
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    /** @return array{0:string,1:string,2:array,3:array,4:?int,5:string} */
    private function selectDestination(
        int $organization,
        int $service,
        int $duration,
        int $booking,
        int $customer,
        ?string $requestedDate,
        ?string $requestedTime,
        ?int $manualProvider,
        ?int $manualResource,
        DateTimeImmutable $now
    ): array {
        $resourceRepository = new ResourceAvailabilityRepository($this->db);
        $providerSelector = new CrossUnitProviderSelector($this->db);
        $resourceRequired = $resourceRepository->requiresResource($organization, $service);
        if (!$resourceRequired && $manualResource !== null) {
            \abort(422, 'این خدمت به منبع فیزیکی نیاز ندارد.');
        }

        $firstDate = $requestedDate ?? $now->format('Y-m-d');
        if ($requestedDate !== null) {
            $lastDate = $requestedDate;
        } else {
            [, $latest] = SchedulingPolicyRepository::bounds(
                (new SchedulingPolicyRepository($this->db))->forOrganization($organization),
                $now
            );
            $lastDate = $latest->format('Y-m-d');
        }
        $dateCursor = new DateTimeImmutable($firstDate, new DateTimeZone('Asia/Tehran'));
        $last = new DateTimeImmutable($lastDate, new DateTimeZone('Asia/Tehran'));

        while ($dateCursor <= $last) {
            $date = $dateCursor->format('Y-m-d');
            $slots = ($this->availability)($organization, $date);
            usort($slots, static fn(array $a, array $b): int => strcmp((string)$a['start'], (string)$b['start']));
            foreach ($slots as $slot) {
                $start = substr((string)($slot['start'] ?? ''), 0, 5);
                $end = substr((string)($slot['end'] ?? ''), 0, 5);
                if (($requestedTime !== null && $start !== $requestedTime)
                    || (int)($slot['remaining'] ?? 0) < 1
                    || !isset($slot['capacity'], $slot['price_irr'])
                    || !\validTime($end)
                    || !\validTime($start)
                    || \intdiv(\toSeconds($end) - \toSeconds($start),60) !== $duration) {
                    continue;
                }
                if (new DateTimeImmutable($date.' '.$start, new DateTimeZone('Asia/Tehran')) <= $now) {
                    continue;
                }
                // A customer cannot hold two confirmed bookings or active
                // payment attempts for the same destination interval.
                // Check this before provider fallback so an otherwise-free
                // alternate provider does not select an unusable slot.
                if ($this->db->query(
                    "SELECT 1 FROM bookings b
                     JOIN slots s ON s.id=b.slot_id
                     WHERE s.organization_id=? AND b.customer_id=? AND b.status='confirmed'
                       AND s.slot_date=? AND s.start_time=? AND s.end_time=? LIMIT 1",
                    [$organization,$customer,$date,$start,$end]
                )->fetchColumn()) {
                    continue;
                }
                if ($this->db->query(
                    "SELECT 1 FROM booking_payment_intents i
                     JOIN slots s ON s.id=i.slot_id
                     WHERE i.organization_id=? AND s.organization_id=? AND i.customer_id=?
                       AND i.purpose='booking'
                       AND i.status IN ('held','requesting','awaiting','verifying','review')
                       AND s.slot_date=? AND s.start_time=? AND s.end_time=? LIMIT 1",
                    [$organization,$organization,$customer,$date,$start,$end]
                )->fetchColumn()) {
                    continue;
                }

                try {
                    $provider = $providerSelector->select(
                        $organization,
                        $service,
                        $date,
                        $start,
                        $end,
                        $booking,
                        $manualProvider
                    );
                } catch (Throwable $error) {
                    if ($requestedDate !== null && $requestedTime !== null
                        || !($error instanceof \RuntimeException)
                        || $error->getCode() !== 409) {
                        throw $error;
                    }
                    continue;
                }

                $resourceId = null;
                $resourceMethod = 'not_required';
                if ($resourceRequired) {
                    if ($manualResource !== null) {
                        $resourceRepository->qualified($organization, $service, $manualResource);
                        if (!$resourceRepository->available($manualResource, $booking, $date, $start, $end)) {
                            if ($requestedDate !== null && $requestedTime !== null) {
                                \abort(409, 'منبع انتخاب‌شده در زمان مقصد ظرفیت ندارد.');
                            }
                            continue;
                        }
                        $resourceId = $manualResource;
                        $resourceMethod = 'manual';
                    } else {
                        $candidates = $this->db->query(
                            'SELECT r.id FROM bookable_resources r
                             JOIN resource_services rs
                               ON rs.organization_id=r.organization_id AND rs.resource_id=r.id
                             WHERE r.organization_id=? AND rs.service_id=? AND r.active=1
                             ORDER BY r.id',
                            [$organization, $service]
                        )->fetchAll();
                        foreach ($candidates as $candidate) {
                            $candidateId = (int)$candidate['id'];
                            if ($resourceRepository->available($candidateId, $booking, $date, $start, $end)) {
                                $resourceId = $candidateId;
                                $resourceMethod = 'automatic';
                                break;
                            }
                        }
                        if ($resourceId === null) {
                            continue;
                        }
                    }
                }

                return [$date, $start, $slot, $provider, $resourceId, $resourceMethod];
            }
            $dateCursor = $dateCursor->modify('+1 day');
        }

        \abort(409, $requestedDate === null
            ? 'در بازه مجاز زمان‌بندی واحد مقصد زمان آزاد و واجد شرایطی پیدا نشد.'
            : 'در تاریخ و ساعت انتخاب‌شده زمان واجد شرایطی در واحد مقصد وجود ندارد.');
    }

    private function lockOrganizations(int $source, int $destination): void
    {
        $parents = $this->db->query(
            'SELECT id,parent_id FROM organizations WHERE id IN (?,?)',
            [$source, $destination]
        )->fetchAll();
        if (count($parents) !== 2) {
            \abort(404, 'واحد مبدأ یا مقصد پیدا نشد.');
        }
        $ids = [$source, $destination];
        foreach ($parents as $organization) {
            if ($organization['parent_id'] !== null) {
                $ids[] = (int)$organization['parent_id'];
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->query(
            "SELECT id,parent_id,is_active,valid_from,valid_until
             FROM organizations WHERE id IN ($placeholders) ORDER BY id FOR UPDATE",
            $ids
        )->fetchAll();
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int)$row['id']] = $row;
        }
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        foreach ([$source, $destination] as $id) {
            $row = $byId[$id] ?? null;
            if (!$row || !(int)$row['is_active']
                || ($row['valid_from'] !== null && $row['valid_from'] > $today)
                || ($row['valid_until'] !== null && $row['valid_until'] < $today)) {
                \abort(409, 'واحد مبدأ یا مقصد فعال و معتبر نیست.');
            }
            if ($row['parent_id'] !== null) {
                $parent = $byId[(int)$row['parent_id']] ?? null;
                if (!$parent || !(int)$parent['is_active']
                    || ($parent['valid_from'] !== null && $parent['valid_from'] > $today)
                    || ($parent['valid_until'] !== null && $parent['valid_until'] < $today)) {
                    \abort(409, 'مجموعه مادر واحد مبدأ یا مقصد فعال نیست.');
                }
            }
        }
    }
}
