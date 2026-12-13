CREATE TABLE organization_referral_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 enabled TINYINT(1) NOT NULL DEFAULT 0,
 allow_single TINYINT(1) NOT NULL DEFAULT 0,
 allow_group TINYINT(1) NOT NULL DEFAULT 0,
 allow_direct TINYINT(1) NOT NULL DEFAULT 0,
 allow_consent TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
