CREATE TABLE organization_breaks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NULL,
 break_date DATE NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 title VARCHAR(150) NOT NULL,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX idx_break_scope(organization_id,break_date,weekday),
 CHECK ((weekday IS NOT NULL AND weekday<=6 AND break_date IS NULL) OR (weekday IS NULL AND break_date IS NOT NULL)),
 CHECK (start_time<end_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
