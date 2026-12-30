-- M15/P0-04: record that the customer approved a cross-unit transfer.
-- Existing transfer history is retained with 0 (not recorded); all new transfers
-- are guarded in the service and write 1 only after the manager attests consent.
ALTER TABLE booking_cross_unit_transfer_history
 ADD COLUMN customer_consent_recorded TINYINT(1) NOT NULL DEFAULT 0
 AFTER resource_selection_method,
 ADD CONSTRAINT chk_cross_transfer_customer_consent
 CHECK (customer_consent_recorded IN (0,1));
