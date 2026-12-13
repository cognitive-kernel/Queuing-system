ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN recovery_expires_at DATETIME NULL;
