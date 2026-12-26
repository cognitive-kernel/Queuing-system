<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$transfer = file_get_contents($root.'/src/Application/Service/CrossUnitBookingTransferService.php');
$selector = file_get_contents($root.'/src/Application/Service/CrossUnitDestinationSelector.php');
$post = file_get_contents($root.'/src/Application/Controller/ManageBookingsPostController.php');

function crossUnitSelectorAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

crossUnitSelectorAssert(
    str_contains($transfer, 'new CrossUnitDestinationSelector($this->db, $this->availability))->select('),
    'Cross-unit transfer must delegate destination selection to its dedicated service'
);
crossUnitSelectorAssert(
    !str_contains($transfer, 'function selectDestination('),
    'Transfer orchestration must not retain destination selection implementation'
);
crossUnitSelectorAssert(
    is_string($post)
        && str_contains($post, "destination_resource_id")
        && str_contains($post, '$manualResource===null?null:(int)$manualResource')
        && str_contains($post, '$manualProvider===null?null:(int)$manualProvider'),
    'Manager transfer must pass optional provider and resource overrides to the transfer service'
);
crossUnitSelectorAssert(
    str_contains($selector, 'new CrossUnitProviderSelector($this->db)')
        && str_contains($selector, 'new ResourceAvailabilityRepository($this->db)')
        && str_contains($selector, '$manualProvider')
        && str_contains($selector, '$manualResource'),
    'Destination selector must retain automatic and manual provider/resource selection'
);
crossUnitSelectorAssert(
    str_contains($transfer, 'reserveCapacity($destinationSlotId)')
        && str_contains($transfer, 'UPDATE bookings')
        && str_contains($transfer, 'beginTransaction()'),
    'Transfer orchestration must retain transaction and booking mutation ownership'
);
crossUnitSelectorAssert(
    !str_contains($selector, 'reserveCapacity(')
        && !str_contains($selector, 'UPDATE bookings')
        && !str_contains($selector, 'INSERT INTO booking_cross_unit_transfer_history'),
    'Destination selection must remain read-only; mutation belongs to transfer orchestration'
);

echo "Cross-unit destination selector contracts passed.\n";
