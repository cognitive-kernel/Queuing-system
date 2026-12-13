<?php
declare(strict_types=1);

function cancelCustomerBooking(int $id, int $customerId): void
{
    $database = new \Queue\Infrastructure\Database(db());
    $service = new \Queue\Service\BookingMutationService($database, new \Queue\Repository\BookingRepository($database), availableSlots(...), audit(...));
    $service->change(0, $id, 'cancel', customer: $customerId);
}
