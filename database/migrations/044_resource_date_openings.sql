-- M03/M04: date-specific additional resource windows.
-- Weekly hours and dated closures retain their existing priority rules.
CREATE TABLE resource_date_openings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 opening_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 note VARCHAR(250) NOT NULL DEFAULT '',
 KEY idx_resource_open_date (resource_id,opening_date,start_time,end_time),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;

