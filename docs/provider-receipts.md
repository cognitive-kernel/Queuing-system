# Providers and receipts

Migration 018 adds organization-scoped service providers, append-only assignment history with company/unit/person snapshots, and issued receipt snapshots with unique receipt numbers.

ProviderAssignmentService is a preliminary manager-only assignment operation for future confirmed bookings before reception. It does not yet enforce provider-specific schedules or capacity and must not be exposed to operators until those checks are implemented. Customer selection, automatic assignment, provider administration, change notifications, receipt issuance, authorization, printing templates and verification remain to be implemented.

Issued receipts are intended to preserve the data at issuance, not dynamically regenerate historical amounts or names. Receipt access must be scoped to the customer or authorized organization. No public personal information should be exposed by verification codes.
