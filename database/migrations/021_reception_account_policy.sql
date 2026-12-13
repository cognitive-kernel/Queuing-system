CREATE TABLE reception_account_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 child_policy ENUM('central','independent','mixed') NOT NULL DEFAULT 'independent',
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;
