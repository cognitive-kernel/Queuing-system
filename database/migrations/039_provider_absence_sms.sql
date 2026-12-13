-- Allow a tenant-specific SMS warning for an emergency provider absence.
-- The outbox event_type is VARCHAR and does not require modification.
ALTER TABLE organization_sms_templates
  MODIFY event_type ENUM('move','cancel','created','reminder','reassigned','absence') NOT NULL;
