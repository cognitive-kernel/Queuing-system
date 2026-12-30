-- M04: record manager-attested customer consent on provider reassignment history.
-- Existing rows remain 0 because historical consent cannot be inferred.
ALTER TABLE booking_provider_assignments
 ADD COLUMN customer_consent_recorded TINYINT(1) NOT NULL DEFAULT 0 AFTER reason,
 ADD CONSTRAINT chk_booking_provider_assignment_consent
 CHECK(customer_consent_recorded IN (0,1));
