<?php
declare(strict_types=1);

namespace Queue\Domain;

use Queue\Validation\Appointment;

final class BookingRequest
{
    public function __construct(
        public readonly int $organizationId,
        public readonly int $customerId,
        public readonly string $date,
        public readonly string $time
    ) {
        if ($organizationId < 1 || $customerId < 1 || !Appointment::date($date) || !Appointment::time($time)) {
            \abort(422, 'اطلاعات نوبت نامعتبر است.');
        }
    }
}
