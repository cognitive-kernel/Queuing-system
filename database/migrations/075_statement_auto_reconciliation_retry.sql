-- Recheck unresolved statement lines after a matching financial record is created.
-- Human decisions and revisions remain authoritative and are excluded by the worker.
ALTER TABLE reception_statement_lines
    ADD COLUMN auto_reconciled_at DATETIME NULL AFTER matched_at,
    ADD KEY idx_statement_auto_reconcile (match_status, auto_reconciled_at, id);
