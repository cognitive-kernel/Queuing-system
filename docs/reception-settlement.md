# Reception and settlement

Migration 017 introduces attendance independent of reservation status, service fee independent of upfront reservation charge, append-only discount and manual receipt records, and organization-scoped payment destinations.

Manual POS and bank transfer receipts require destination, transaction reference and actual payment timestamp (UTC in storage, Tehran local time in UI). Cash has no bank reference requirement. Manual receipts are not bank-verified. The unique request token is intended for idempotency; destination/reference/time uniqueness is a preliminary duplicate guard, not cross-tenant bank reconciliation.

SettlementBalance calculates discounted service fee, net collected after online refunds, outstanding balance and overpayment. No automatic refund is initiated.

Remaining implementation: scoped reception controllers and transactional services, permission and approval policies, account administration, receipt correction and reconciliation, reports, SMS, UI and integration tests. Do not expose these tables for direct operator edits.
