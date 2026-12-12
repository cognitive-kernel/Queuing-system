CREATE TABLE reception_discount_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 max_percent TINYINT UNSIGNED NOT NULL DEFAULT 100,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(max_percent<=100)
) ENGINE=InnoDB;
ALTER TABLE reception_discounts ADD request_token CHAR(64) NULL UNIQUE;
