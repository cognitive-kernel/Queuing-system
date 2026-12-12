ALTER TABLE organizations ADD COLUMN valid_from DATE NULL, ADD COLUMN valid_until DATE NULL, ADD COLUMN manual_enabled TINYINT(1) NOT NULL DEFAULT 1;
UPDATE organizations SET manual_enabled=is_active;
ALTER TABLE organizations ADD CONSTRAINT chk_org_validity CHECK(valid_until IS NULL OR valid_from IS NULL OR valid_until>=valid_from);
