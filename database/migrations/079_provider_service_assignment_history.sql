-- M04: append-only audit history for provider/service eligibility and tariff overrides.
-- Provider/service identifiers are intentionally not foreign-keyed so historical
-- before/after evidence survives catalog cleanup. The tenant and actor remain protected.
CREATE TABLE provider_service_assignment_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 previous_fee_override_irr BIGINT UNSIGNED NULL,
 new_fee_override_irr BIGINT UNSIGNED NULL,
 previous_active TINYINT(1) NULL,
 new_active TINYINT(1) NOT NULL,
 change_type ENUM('created','updated') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_provider_service_history_pair(organization_id,provider_id,service_id,changed_at,id),
 KEY idx_provider_service_history_actor(changed_by,changed_at),
 CONSTRAINT fk_provider_service_history_org
   FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_provider_service_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(new_active IN (0,1)),
 CHECK(previous_active IS NULL OR previous_active IN (0,1)),
 CHECK(
   (change_type='created' AND previous_active IS NULL
      AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type='updated' AND previous_active IS NOT NULL
      AND (previous_fee_override_irr IS NULL OR new_fee_override_irr IS NULL
           OR previous_fee_override_irr<>new_fee_override_irr
           OR previous_active<>new_active)
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
