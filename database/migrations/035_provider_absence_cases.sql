CREATE TABLE provider_absence_cases (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 absence_record_id BIGINT UNSIGNED NOT NULL,
 original_date DATE NOT NULL,
 original_start TIME NOT NULL,
 original_end TIME NOT NULL,
 created_at DATETIME NOT NULL,
 contact_note VARCHAR(250) NULL,
 contacted_at DATETIME NULL,
 UNIQUE KEY uq_absence_booking(absence_record_id,booking_id),
 KEY idx_absence_case_org(organization_id,id),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO provider_absence_cases(organization_id,booking_id,provider_id,absence_record_id,original_date,original_start,original_end,created_at) SELECT s.organization_id,b.id,a.provider_id,x.id,s.slot_date,s.start_time,s.end_time,UTC_TIMESTAMP() FROM provider_absences x JOIN booking_provider_assignments a ON a.provider_id=x.provider_id JOIN bookings b ON b.id=a.booking_id JOIN slots s ON s.id=b.slot_id JOIN service_providers p ON p.id=a.provider_id AND p.organization_id=s.organization_id WHERE b.status='confirmed' AND x.absence_date=s.slot_date AND x.start_time<s.end_time AND x.end_time>s.start_time AND NOT EXISTS(SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id);
