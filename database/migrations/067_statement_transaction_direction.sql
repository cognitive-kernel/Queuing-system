-- M10: distinguish incoming credits from outgoing debits in bank statements.
-- Existing rows are incoming-only under migration 054 and therefore default to credit.
ALTER TABLE reception_statement_lines
 ADD COLUMN direction ENUM('credit','debit') NOT NULL DEFAULT 'credit' AFTER amount_irr,
 ADD INDEX idx_statement_direction(account_id,direction,match_status);
