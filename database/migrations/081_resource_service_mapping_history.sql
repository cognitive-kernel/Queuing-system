-- M04: append-only audit history for manual resource-to-service matching changes.
-- Historical resource/service IDs remain values so catalog cleanup cannot erase evidence.
CREATE TABLE resource_service_mapping_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 change_type ENUM('attached','detached') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_resource_service_mapping_history_pair(organization_id,resource_id,service_id,changed_at,id),
 KEY idx_resource_service_mapping_history_actor(changed_by,changed_at),
 CONSTRAINT fk_resource_service_mapping_history_org
   FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_resource_service_mapping_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(
   (change_type='attached' AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type='detached' AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
