Apply migration 010. Generate a separate 32-byte random hex INTEGRATION_KEY, keep it outside source control and back it up securely. AES-256-GCM binds credentials to organization and purpose. This commit stores settings only; provider resolution, payment initiation/verification, reservation holds and refunds are not yet connected. Do not enable paid booking in production until those are implemented.

Migration 011 adds separate parent policies for SMS and payments. Central forces parent credentials, independent forbids inheritance, mixed allows either. The effectiveIntegration resolver returns decrypted credentials only for internal transport use; never expose its result in a view. Existing transport and payment flows still need wiring. Policy changes must not change credentials of already initiated payment transactions; snapshot provider identity in the future payment ledger.

Booking notification worker now resolves tenant SMS policy at send time and uses the effective tenant Kavenegar credential and sender. No global fallback is allowed for booking notifications. Platform OTP remains separate. Missing or disabled tenant configuration leaves notifications subject to the existing retry/failure workflow. Live provider verification is pending.

Migration 012 adds payment intents with immutable amount and encrypted merchant snapshots. BookingPrice uses integer IRR arithmetic, rounds deposits up to the nearest rial, and rejects zero-price paid bookings. Default inherited policy is free. The intent repository requires a caller-owned transaction and capacity reservation. Checkout and expiry are not yet wired; no live payments should be accepted.

Direct booking now rejects paid policies until checkout is connected. Free bookings store zero fee. PaymentHoldService reserves capacity and creates an intent atomically; it is not exposed as a route yet. The expiry CLI releases only untouched held intents, never ambiguous provider transactions. Schedule it once checkout is enabled.

Added Zarinpal request/verify adapter and checkout initiation service. The service uses the encrypted merchant snapshot and atomically claims an intent before calling the provider. Uncertain outcomes are retained for review. Public routes, verified booking finalization, reconciliation and live provider validation remain pending. Do not enable live checkout yet.

PaymentConfirmationService verifies the stored authority and amount server-side, claims verification atomically, and creates the booking, records payment and queues notification/reminder in one transaction without reserving capacity again. Ambiguous results retain capacity for review. Public callback wiring, crash recovery, late payment handling and refund reconciliation remain required before enabling checkout.

Checkout routes are wired behind PAYMENT_ENABLED=0 by default. Configure PAYMENT_CALLBACK_URL as the trusted absolute HTTPS URL ending in /?route=payment-return. Callback verifies provider data regardless of browser Status and exposes no customer details. Do not enable until recovery, expiry and provider validation are complete.

Migration 013 adds state-change timestamps. Run recover-payments.php periodically to recover stale claims and retry verification of known authorities. Unknown authorities require operator investigation. reconcile-payment.php releases capacity only after an operator independently confirms permanent closure without payment; expiry alone is insufficient. Automatic refunds are not implemented. Keep payment disabled pending provider validation and crash/concurrency review.

Migration 014 records independently confirmed external refunds, including partial refunds, with serialized amount checks and audit entries. The CLI does not initiate a bank refund. Scoped financial reporting groups by original appointment date, not settlement date, and distinguishes collected, refunded and net collected amounts. Automatic refund integration and customer history remain pending.

Customer dashboard displays the latest 100 payments scoped to the authenticated customer. Manager reports show up to 200 scoped payments in the selected appointment-date range, prioritizing unresolved states. Neither view selects merchant snapshots or callback tokens. These are read-only views; refund execution and operator reconciliation remain separate.

Verified payments for elapsed appointments or inactive organizations/customers are retained in review with the verified provider reference and timestamp; no appointment is created. Operator resolution is required. Such payments must not be reconciled as unpaid.

Migration 016 adds the refunded terminal state for verified payments without a booking. The external-refund recording CLI releases the held capacity only after the entire collected amount has been independently confirmed refunded, under the organization and intent locks. Verified review payments count as collected in reports and are excluded from automatic verification retries. No bank transfer is initiated by this CLI.

The booking page displays the effective free/deposit/full price, upfront amount and original remaining fee using the same BookingPrice calculation as checkout. Payment history distinguishes net collected after refunds from the original remaining fee; it does not represent a separately collected balance or an enforceable debt after cancellation.

Financial CSV export includes all payment intents in the selected original appointment date range and authorized organization scope, without the dashboard's 200-row limit. It excludes credentials and checkout tokens, uses UTF-8 BOM and spreadsheet formula escaping, and is rate limited. CSV is Excel-compatible, not native XLSX.
