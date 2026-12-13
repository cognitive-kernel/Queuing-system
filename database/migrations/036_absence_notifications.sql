ALTER TABLE organization_sms_templates
 MODIFY event_type ENUM('move','cancel','created','reminder','absence','restored','reassigned') NOT NULL;

-- Pause workers during upgrade. Do not send retroactive alerts.
CREATE TEMPORARY TABLE conflicted_bookings AS
 SELECT DISTINCT b.id FROM bookings b
 JOIN slots s ON s.id=b.slot_id
 JOIN booking_provider_assignments a ON a.booking_id=b.id
 JOIN service_providers p ON p.id=a.provider_id AND p.organization_id=s.organization_id
 JOIN provider_absences x ON x.provider_id=p.id AND x.absence_date=s.slot_date
 WHERE b.status='confirmed' AND x.start_time<s.end_time AND x.end_time>s.start_time
 AND NOT EXISTS (SELECT 1 FROM booking_provider_assignments n WHERE n.booking_id=b.id AND n.id>a.id);
START TRANSACTION;
DELETE r FROM booking_reminders r JOIN conflicted_bookings c ON c.id=r.booking_id;
UPDATE booking_sms_outbox n JOIN conflicted_bookings c ON c.id=n.booking_id
 SET n.superseded_at=UTC_TIMESTAMP()
 WHERE n.event_type IN ('reminder','legacy') AND n.status IN ('pending','failed','sending') AND n.superseded_at IS NULL;
COMMIT;
DROP TEMPORARY TABLE conflicted_bookings;
