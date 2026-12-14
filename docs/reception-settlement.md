# Reception and settlement

Migration 017 introduces attendance independent of reservation status, service fee independent of upfront reservation charge, append-only discount and manual receipt records, and organization-scoped payment destinations.

Manual POS and bank transfer receipts require destination, transaction reference and actual payment timestamp (UTC in storage, Tehran local time in UI). Cash has no bank reference requirement. Manual receipts are not bank-verified. The unique request token is intended for idempotency; destination/reference/time uniqueness is a preliminary duplicate guard, not cross-tenant bank reconciliation.

SettlementBalance calculates discounted service fee, net collected after online refunds, outstanding balance and overpayment. No automatic refund is initiated.

Remaining implementation: scoped reception controllers and transactional services, permission and approval policies, account administration, receipt correction and reconciliation, reports, SMS, UI and integration tests. Do not expose these tables for direct operator edits.


## Append-only manual receipt corrections (M10)
Migration 052 records a correction of a mistaken manual collection in `reception_receipt_corrections`; it never deletes or changes the original collection. Unit managers only may append corrections while the booking reception is open; cumulative corrections may not exceed the original manual receipt. Settlement and subsequently issued snapshots subtract corrections. Previously issued snapshots are immutable. This is bookkeeping, NOT proof or execution of a customer refund or bank reversal. Accounting sign-off, cash refunds, reconciliation and correction after completed service remain separate unfinished workflows.
