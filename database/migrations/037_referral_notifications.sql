-- Expand the tenant SMS template event type for provider reassignment.
-- Apply once to existing databases before deploying the new service.
ALTER TABLE organization_sms_templates
  MODIFY event_type ENUM('move','cancel','created','reminder','reassigned') NOT NULL;
