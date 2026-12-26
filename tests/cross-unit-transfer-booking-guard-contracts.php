<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$transfer = file_get_contents($root.'/src/Application/Service/CrossUnitBookingTransferService.php');
$guard = file_get_contents($root.'/src/Application/Service/CrossUnitTransferBookingGuard.php');

function crossUnitBookingGuardAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

crossUnitBookingGuardAssert(
    str_contains($transfer, 'CrossUnitTransferBookingGuard')
        && str_contains($transfer, 'assertEligible(')
        && str_contains($transfer, '$booking ='),
    'Cross-unit transfer must delegate source-booking eligibility to its guard'
);
foreach ([
    "status'] !== 'confirmed'",
    'FROM booking_receptions',
    'FROM queue_tickets',
    'FROM reception_receipts',
    'FROM reception_discounts',
    "slot_date'].' '.$booking['start_time']",
] as $inlineCheck) {
    crossUnitBookingGuardAssert(
        !str_contains($transfer, $inlineCheck),
        'Booking eligibility check must not remain embedded in transfer orchestration: '.$inlineCheck
    );
}
foreach ([
    "status'] !== 'confirmed'",
    'new DateTimeImmutable(',
    'booking_receptions',
    'queue_tickets',
    'reception_receipts',
    'reception_discounts',
    'service_id',
    'Asia/Tehran',
] as $contract) {
    crossUnitBookingGuardAssert(
        str_contains($guard, $contract),
        'Booking guard is missing required eligibility contract: '.$contract
    );
}
crossUnitBookingGuardAssert(
    !preg_match('/\\b(?:INSERT\\s+INTO|UPDATE\\s+[a-z_]+|DELETE\\s+FROM|beginTransaction|commit\\(|rollBack\\()/i', $guard),
    'Booking eligibility guard must remain read-only and must not own the transfer transaction'
);
crossUnitBookingGuardAssert(
    str_contains($transfer, '$paymentState =')
        && str_contains($transfer, 'CrossUnitDestinationSelector')
        && str_contains($transfer, 'BookingRepository'),
    'Transfer orchestration must retain payment, destination selection and mutation ownership'
);

echo "Cross-unit transfer booking guard contracts passed.\\n";
