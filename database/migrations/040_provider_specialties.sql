-- Unit-specific professional specialties, independent of service names.
-- Preserve legacy service_providers.job_title and booked title snapshots.
ALTER TABLE service_providers
 ADD UNIQUE KEY uq_provider_org_id(organization_id,id);

CREATE TABLE provider_specialties (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_provider_specialty_name (organization_id,name),
 UNIQUE KEY uq_provider_specialty_org_id (organization_id,id),
 FOREIGN KEY (organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;

CREATE TABLE provider_specialty_assignments (
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 specialty_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (organization_id,provider_id,specialty_id),
 INDEX idx_provider_specialty_lookup (organization_id,specialty_id),
 FOREIGN KEY (organization_id,provider_id) REFERENCES service_providers(organization_id,id),
 FOREIGN KEY (organization_id,specialty_id) REFERENCES provider_specialties(organization_id,id)
) ENGINE=InnoDB;

-- Backfill existing specialties for the relevant unit, without modifying
-- historical assignments or receipts. Re-running is safe after the first DDL.
INSERT INTO provider_specialties(organization_id,name)
SELECT DISTINCT p.organization_id,TRIM(p.job_title)
FROM service_providers p
WHERE TRIM(p.job_title)<>''
ON DUPLICATE KEY UPDATE id=id;

INSERT IGNORE INTO provider_specialty_assignments(organization_id,provider_id,specialty_id)
SELECT p.organization_id,p.id,s.id
FROM service_providers p
JOIN provider_specialties s ON s.organization_id=p.organization_id AND s.name=TRIM(p.job_title)
WHERE TRIM(p.job_title)<>'';
