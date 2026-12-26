<?php
declare(strict_types=1);

namespace Queue\Service;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Queue\Infrastructure\Database;
use Queue\Repository\ResourceAvailabilityRepository;
use Queue\Repository\SchedulingPolicyRepository;
use Throwable;

/**
 * Selects an eligible destination slot, provider and resource for a cross-unit transfer.
 * Selection is read-only; the transfer service owns reservation and mutation.
 */
final class CrossUnitDestinationSelector
{
    public function __construct(
        private readonly Database $db,
        private readonly Closure $availability
    ) {
    }

    /** @return array{0:string,1:string,2:array,3:array,4:?int,5:string} */
    public function select(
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

}
