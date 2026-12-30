-- M04/M11: append-only service catalog history because name/code are automatic
-- cross-unit matching keys and duration/fee/active affect future booking eligibility.
CREATE TABLE service_type_change_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 previous_name VARCHAR(150) NULL,
 new_name VARCHAR(150) NOT NULL,
 previous_service_code VARCHAR(64) NULL,
 new_service_code VARCHAR(64) NULL,
 previous_duration_minutes SMALLINT UNSIGNED NULL,
 new_duration_minutes SMALLINT UNSIGNED NOT NULL,
 previous_fee_irr BIGINT UNSIGNED NULL,
 new_fee_irr BIGINT UNSIGNED NOT NULL,
 previous_active TINYINT(1) NULL,
 new_active TINYINT(1) NOT NULL,
 change_type ENUM('created','updated','enabled','disabled') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_service_type_history_service(organization_id,service_id,changed_at,id),
 KEY idx_service_type_history_actor(changed_by,changed_at),
 CONSTRAINT fk_service_type_history_org
   FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_service_type_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(new_duration_minutes BETWEEN 5 AND 240),
 CHECK(new_fee_irr<=1000000000000),
 CHECK(new_active IN (0,1)),
 CHECK(previous_active IS NULL OR previous_active IN (0,1)),
 CHECK(
   (change_type='created' AND previous_name IS NULL AND previous_duration_minutes IS NULL
      AND previous_fee_irr IS NULL AND previous_active IS NULL
      AND previous_service_code IS NULL
      AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type='updated' AND previous_name IS NOT NULL AND previous_duration_minutes IS NOT NULL
      AND previous_fee_irr IS NOT NULL AND previous_active IS NOT NULL
      AND (NOT (previous_name <=> new_name)
           OR NOT (previous_service_code <=> new_service_code)
           OR previous_duration_minutes<>new_duration_minutes
           OR previous_fee_irr<>new_fee_irr)
      AND previous_active=new_active
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='enabled' AND previous_name=new_name
      AND (previous_service_code <=> new_service_code)
      AND previous_duration_minutes=new_duration_minutes
      AND previous_fee_irr=new_fee_irr
      AND previous_active=0 AND new_active=1
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='disabled' AND previous_name=new_name
      AND (previous_service_code <=> new_service_code)
      AND previous_duration_minutes=new_duration_minutes
      AND previous_fee_irr=new_fee_irr
      AND previous_active=1 AND new_active=0
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
