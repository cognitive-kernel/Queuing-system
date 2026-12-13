CREATE TABLE provider_weekly_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_week(provider_id,weekday),
 CHECK(weekday BETWEEN 0 AND 6),
 CHECK(end_time>start_time),
 CHECK(capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;
CREATE TABLE provider_absences (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider_id BIGINT UNSIGNED NOT NULL,
 absence_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 reason VARCHAR(250) NOT NULL DEFAULT '',
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_absence(provider_id,absence_date),
 CHECK(end_time>start_time)
) ENGINE=InnoDB;
