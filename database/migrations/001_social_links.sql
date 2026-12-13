CREATE TABLE IF NOT EXISTS organization_social_links (
 organization_id BIGINT UNSIGNED NOT NULL,
 platform VARCHAR(32) NOT NULL,
 url VARCHAR(500) NOT NULL,
 PRIMARY KEY (organization_id, platform),
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
