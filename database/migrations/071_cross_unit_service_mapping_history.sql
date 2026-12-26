-- M11: append-only audit history for manual cross-unit service mapping changes.
-- Historical service IDs and mapping IDs are intentionally not foreign-keyed so removals
-- and later catalog cleanup cannot erase the before/after evidence.
CREATE TABLE organization_service_mapping_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 mapping_id BIGINT UNSIGNED NOT NULL,
 source_organization_id BIGINT UNSIGNED NOT NULL,
 source_service_id BIGINT UNSIGNED NOT NULL,
 destination_organization_id BIGINT UNSIGNED NOT NULL,
 previous_destination_service_id BIGINT UNSIGNED NULL,
 new_destination_service_id BIGINT UNSIGNED NULL,
 change_type ENUM('created','updated','removed') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_service_mapping_history_source(source_organization_id,changed_at,id),
 KEY idx_service_mapping_history_mapping(mapping_id,id),
 KEY idx_service_mapping_history_actor(changed_by,changed_at),
 CONSTRAINT fk_service_mapping_history_source_org
   FOREIGN KEY(source_organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_service_mapping_history_destination_org
   FOREIGN KEY(destination_organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_service_mapping_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(source_organization_id<>destination_organization_id),
 CHECK(
   (change_type='created' AND previous_destination_service_id IS NULL AND new_destination_service_id IS NOT NULL)
   OR
   (change_type='updated' AND previous_destination_service_id IS NOT NULL
      AND new_destination_service_id IS NOT NULL
      AND previous_destination_service_id<>new_destination_service_id
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='removed' AND previous_destination_service_id IS NOT NULL
      AND new_destination_service_id IS NULL
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
