-- Persist immutable service/provider selections for new bookings and payment holds.
-- Legacy records retain NULL selection; existing financial snapshots remain unchanged.
ALTER TABLE bookings
 ADD COLUMN service_id BIGINT UNSIGNED NULL,
 ADD COLUMN provider_id BIGINT UNSIGNED NULL;
ALTER TABLE booking_payment_intents
 ADD COLUMN service_id BIGINT UNSIGNED NULL,
 ADD COLUMN provider_id BIGINT UNSIGNED NULL;
ALTER TABLE bookings
 ADD CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES service_types(id),
 ADD CONSTRAINT fk_booking_provider FOREIGN KEY (provider_id) REFERENCES service_providers(id);
ALTER TABLE booking_payment_intents
 ADD CONSTRAINT fk_payment_service FOREIGN KEY (service_id) REFERENCES service_types(id),
 ADD CONSTRAINT fk_payment_provider FOREIGN KEY (provider_id) REFERENCES service_providers(id);
