-- M12: make correction/removal reason requirements explicit at the database boundary.
-- Migration 071 remains immutable; this adds the missing NOT NULL branch to its check.
ALTER TABLE organization_service_mapping_history
 ADD CONSTRAINT chk_service_mapping_history_reason CHECK(
   (change_type='created' AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type IN ('updated','removed') AND reason IS NOT NULL
      AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 );
