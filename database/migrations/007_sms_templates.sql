CREATE TABLE IF NOT EXISTS organization_sms_templates (
 organization_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('move','cancel') NOT NULL,
 template VARCHAR(500) NOT NULL,
 PRIMARY KEY(organization_id,event_type),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
