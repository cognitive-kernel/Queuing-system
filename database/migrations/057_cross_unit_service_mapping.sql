-- P0-04: stable service identity and explicit manual cross-unit overrides.
-- Automatic matching uses service_code first, then an exact normalized name.
-- Manual mappings are persisted separately and never alter historical bookings.
ALTER TABLE service_types
    ADD COLUMN service_code VARCHAR(64) NULL AFTER name,
    ADD UNIQUE KEY uq_service_code (organization_id, service_code),
    ADD UNIQUE KEY uq_service_scoped (organization_id, id);

CREATE TABLE organization_service_mappings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_organization_id BIGINT UNSIGNED NOT NULL,
    source_service_id BIGINT UNSIGNED NOT NULL,
    destination_organization_id BIGINT UNSIGNED NOT NULL,
    destination_service_id BIGINT UNSIGNED NOT NULL,
    mapping_method ENUM('manual') NOT NULL DEFAULT 'manual',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_org_service_mapping (
        source_organization_id, source_service_id, destination_organization_id
    ),
    KEY idx_destination_service_mapping (
        destination_organization_id, destination_service_id
    ),
    CONSTRAINT fk_osm_source_service
        FOREIGN KEY (source_organization_id, source_service_id)
        REFERENCES service_types (organization_id, id),
    CONSTRAINT fk_osm_destination_service
        FOREIGN KEY (destination_organization_id, destination_service_id)
        REFERENCES service_types (organization_id, id),
    CONSTRAINT fk_osm_source_org
        FOREIGN KEY (source_organization_id) REFERENCES organizations(id),
    CONSTRAINT fk_osm_destination_org
        FOREIGN KEY (destination_organization_id) REFERENCES organizations(id),
    CONSTRAINT fk_osm_created_by
        FOREIGN KEY (created_by) REFERENCES users(id),
    CHECK (source_organization_id <> destination_organization_id)
) ENGINE=InnoDB;
