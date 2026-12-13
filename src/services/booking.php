<?php
declare(strict_types=1);

function createBooking(int $org, string $date, string $time, int $customerId, ?int $serviceId=null, ?int $providerId=null, ?int $resourceId=null): string
{
    $database = new \Queue\Infrastructure\Database(db());
    $service = new \Queue\Service\BookingService(
        $database,
        new \Queue\Repository\BookingRepository($database),
        availableSlots(...),
        audit(...)
    );
    return $service->create(new \Queue\Domain\BookingRequest($org, $customerId, $date, $time,$serviceId,$providerId,$resourceId));
}
