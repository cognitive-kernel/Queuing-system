-- M03/M04: independent optional operating windows and unavailable periods
-- for rooms, chairs, machines and bays. Existing resource records inherit
-- the unit's availability until at least one weekday row is configured.
CREATE TABLE resource_weekly_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 UNIQUE KEY uq_resource_week_window (resource_id,weekday,start_time,end_time),
 KEY idx_resource_weekday (resource_id,weekday),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (weekday BETWEEN 0 AND 6),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;

CREATE TABLE resource_absences (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 absence_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 reason VARCHAR(250) NOT NULL DEFAULT '',
 KEY idx_resource_absence (resource_id,absence_date,start_time,end_time),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;
