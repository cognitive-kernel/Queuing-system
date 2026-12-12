<?php
declare(strict_types=1);

function changeManagedBooking(int $org, int $id, string $action, string $date, string $time): void
{
    requireManage($org);
    $database = new \Queue\Infrastructure\Database(db());
    $service = new \Queue\Service\BookingMutationService($database, new \Queue\Repository\BookingRepository($database), availableSlots(...), audit(...));
    $service->change($org, $id, $action, $date, $time);
}
