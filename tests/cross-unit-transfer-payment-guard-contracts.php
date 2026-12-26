<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$transfer = file_get_contents($root.'/src/Application/Service/CrossUnitBookingTransferService.php');
$guard = file_get_contents($root.'/src/Application/Service/CrossUnitTransferPaymentGuard.php');

function crossUnitPaymentGuardAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

crossUnitPaymentGuardAssert(
    str_contains($transfer, "(new CrossUnitTransferPaymentGuard($this->db))->assertEligible(")
        && str_contains($transfer, "$paymentState['payments']")
        && str_contains($transfer, "$paymentState['verified_paid']"),
    'Cross-unit transfer must delegate payment eligibility and consume its verified result'
);
crossUnitPaymentGuardAssert(
    !str_contains($transfer, 'FROM booking_payment_intents i')
        && !str_contains($transfer, 'FROM booking_refund_obligations'),
    'Payment trail validation must not remain embedded in transfer orchestration'
);
foreach ([
    'booking_payment_intents i',
    'booking_cross_unit_transfer_history',
    'booking_payment_refunds',
    'booking_refund_obligations',
    "status IN ('held','requesting','awaiting','verifying','review')",
    'payment_slot_organization_id',
    'verified_paid',
] as $contract) {
    crossUnitPaymentGuardAssert(
        str_contains($guard, $contract),
        'Payment guard is missing required payment safety contract: '.$contract
    );
}
crossUnitPaymentGuardAssert(
    !preg_match('/\\b(?:INSERT\\s+INTO|UPDATE\\s+[a-z_]+|DELETE\\s+FROM|beginTransaction|commit\\(|rollBack\\()/i', $guard),
    'Payment eligibility guard must remain read-only and must not own the transfer transaction'
);
crossUnitPaymentGuardAssert(
    str_contains($transfer, '$verifiedPaid')
        && str_contains($transfer, '$refundRequired = max(0, $verifiedPaid - $destinationFee)'),
    'Transfer orchestration must retain tariff-difference and refund allocation ownership'
);

echo "Cross-unit transfer payment guard contracts passed.\\n";
