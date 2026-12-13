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
        public readonly string $time,
        public readonly ?int $serviceId = null,
        public readonly ?int $providerId = null,
        public readonly ?int $resourceId = null
    ) {
        if ($organizationId < 1 || $customerId < 1 || !Appointment::date($date) || !Appointment::time($time) || ($serviceId!==null && $serviceId<1) || ($providerId!==null && $providerId<1) || ($resourceId!==null && $resourceId<1) || (($serviceId===null)!==($providerId===null)) || ($resourceId!==null && $serviceId===null)) {
            \abort(422, 'اطلاعات نوبت نامعتبر است.');
        }
    }
}
