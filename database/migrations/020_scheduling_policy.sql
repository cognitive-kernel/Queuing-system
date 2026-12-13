CREATE TABLE organization_scheduling_policy (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 horizon_value SMALLINT UNSIGNED NOT NULL DEFAULT 90,
 horizon_unit ENUM('hour','day','week','month') NOT NULL DEFAULT 'day',
 minimum_notice_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 gap_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(horizon_value BETWEEN 1 AND 8760),
 CHECK(gap_minutes<=240)
) ENGINE=InnoDB;
