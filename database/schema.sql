CREATE DATABASE IF NOT EXISTS queuing_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE queuing_system;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 phone VARCHAR(20) NULL UNIQUE,
 first_name VARCHAR(90) NOT NULL,
 last_name VARCHAR(90) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 session_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
 must_change_password TINYINT(1) NOT NULL DEFAULT 0,
 recovery_expires_at DATETIME NULL,
 is_superadmin TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE organizations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 parent_id BIGINT UNSIGNED NULL,
 name VARCHAR(150) NOT NULL,
 slug VARCHAR(110) NOT NULL UNIQUE,
 logo_path VARCHAR(255) NULL,
 description TEXT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(parent_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 INDEX idx_org_parent (parent_id)
) ENGINE=InnoDB;

CREATE TABLE organization_users (
 user_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 role ENUM('manager','staff') NOT NULL DEFAULT 'staff',
 PRIMARY KEY(user_id, organization_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reception_operator_roles (
 organization_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 role ENUM('reception','finance') NOT NULL,
 granted_by BIGINT UNSIGNED NOT NULL,
 granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(organization_id,user_id,role),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(granted_by) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_reception_operator_user(user_id,organization_id)
) ENGINE=InnoDB;

-- Weekdays: 0=Saturday ... 6=Friday; time zone: Asia/Tehran.
CREATE TABLE weekly_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 slot_minutes SMALLINT UNSIGNED NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL,
 price_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 INDEX idx_weekly (organization_id, weekday),
 CONSTRAINT chk_weekday CHECK (weekday BETWEEN 0 AND 6),
 CONSTRAINT chk_hours CHECK (end_time > start_time),
 CONSTRAINT chk_slot CHECK (slot_minutes BETWEEN 5 AND 240),
 CONSTRAINT chk_capacity CHECK (capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;

CREATE TABLE date_overrides (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 is_closed TINYINT(1) NOT NULL DEFAULT 0,
 start_time TIME NULL,
 end_time TIME NULL,
 slot_minutes SMALLINT UNSIGNED NULL,
 capacity SMALLINT UNSIGNED NULL,
 price_irr BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_org_day(organization_id, work_date),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE slots (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 slot_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL,
 booked_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 price_irr BIGINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_slot (organization_id,slot_date,start_time),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT chk_slot_count CHECK(booked_count <= capacity)
) ENGINE=InnoDB;

CREATE TABLE bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slot_id BIGINT UNSIGNED NOT NULL,
 customer_id BIGINT UNSIGNED NOT NULL,
 fee_irr BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NULL,
 provider_id BIGINT UNSIGNED NULL,
 status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
 reference_code CHAR(16) NOT NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 cancelled_at TIMESTAMP NULL,
 FOREIGN KEY(slot_id) REFERENCES slots(id) ON DELETE RESTRICT,
 FOREIGN KEY(customer_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_customer (customer_id, status),
 INDEX idx_bookings_slot (slot_id, status)
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
 bucket VARCHAR(120) NOT NULL PRIMARY KEY,
 hits SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 expires_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_id BIGINT UNSIGNED NULL,
 action VARCHAR(90) NOT NULL,
 organization_id BIGINT UNSIGNED NULL,
 payload_json JSON NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_time (created_at),
 FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organization_social_links (
 organization_id BIGINT UNSIGNED NOT NULL,
 platform VARCHAR(32) NOT NULL,
 url VARCHAR(500) NOT NULL,
 PRIMARY KEY (organization_id, platform),
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organization_profiles (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 legal_name VARCHAR(150) NOT NULL DEFAULT '',
 registration_number VARCHAR(50) NOT NULL DEFAULT '',
 phone VARCHAR(50) NOT NULL DEFAULT '',
 email VARCHAR(254) NOT NULL DEFAULT '',
 province VARCHAR(100) NOT NULL DEFAULT '',
 city VARCHAR(100) NOT NULL DEFAULT '',
 address VARCHAR(1000) NOT NULL DEFAULT '',
 postal_code VARCHAR(20) NOT NULL DEFAULT '',
 about TEXT NOT NULL,
 latitude DECIMAL(9,6) NULL,
 longitude DECIMAL(9,6) NULL,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CHECK ((latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_sms_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 mobile VARCHAR(20) NOT NULL,
 message TEXT NOT NULL,
 event_type VARCHAR(16) NOT NULL DEFAULT 'legacy',
 superseded_at DATETIME NULL,
 INDEX idx_sms_booking_event(booking_id,event_type,status),
 status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 claimed_at DATETIME NULL,
 sent_at DATETIME NULL,
 INDEX idx_sms_queue(status,next_attempt_at),
 FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_sms_reconciliation_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 notification_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('accepted','not-accepted') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(255) NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL,
 claimed_at DATETIME NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_sms_reconcile_notification(notification_id,id),
 INDEX idx_sms_reconcile_org(organization_id,decided_at,id),
 FOREIGN KEY (notification_id) REFERENCES booking_sms_outbox(id) ON DELETE RESTRICT,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK (CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500),
 CHECK (CHAR_LENGTH(TRIM(evidence_reference)) BETWEEN 1 AND 255)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organization_sms_templates (
 organization_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('move','cancel','created','reminder','reassigned','absence') NOT NULL,
 template VARCHAR(500) NOT NULL,
 PRIMARY KEY(organization_id,event_type),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organization_reminders (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 minutes_before SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS booking_reminders (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 due_at DATETIME NOT NULL,
 INDEX idx_reminder_due(due_at),
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organization_integrations (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 sms_child_policy ENUM('central','independent','mixed') NOT NULL DEFAULT 'mixed',
 payment_child_policy ENUM('central','independent','mixed') NOT NULL DEFAULT 'mixed',
 sms_provider ENUM('inherit','disabled','kavenegar') NOT NULL DEFAULT 'inherit',
 sms_secret TEXT NULL,
 sms_sender VARCHAR(40) NOT NULL DEFAULT '',
 payment_provider ENUM('inherit','disabled','zarinpal') NOT NULL DEFAULT 'inherit',
 payment_secret TEXT NULL,
 booking_mode ENUM('inherit','free','deposit','full') NOT NULL DEFAULT 'inherit',
 deposit_percent TINYINT UNSIGNED NOT NULL DEFAULT 30,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CHECK(deposit_percent BETWEEN 1 AND 100)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_payment_intents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 public_token CHAR(64) NOT NULL UNIQUE,
 organization_id BIGINT UNSIGNED NOT NULL,
 customer_id BIGINT UNSIGNED NOT NULL,
 slot_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NULL,
 provider_id BIGINT UNSIGNED NULL,
 booking_id BIGINT UNSIGNED NULL,
 purpose ENUM('booking','topup') NOT NULL DEFAULT 'booking',
 capacity_reserved TINYINT UNSIGNED NOT NULL DEFAULT 1,
 CONSTRAINT chk_payment_capacity_reserved CHECK(capacity_reserved IN (0,1)),
 provider_owner_id BIGINT UNSIGNED NOT NULL,
 provider VARCHAR(32) NOT NULL,
 merchant_snapshot TEXT NOT NULL,
 state_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 total_irr BIGINT UNSIGNED NOT NULL,
 deposit_percent TINYINT UNSIGNED NOT NULL,
 payable_irr BIGINT UNSIGNED NOT NULL,
 status ENUM('held','requesting','awaiting','verifying','paid','expired','failed','review','refunded') NOT NULL DEFAULT 'held',
 authority VARCHAR(128) NULL,
 verification_claim CHAR(32) NULL,
 provider_reference VARCHAR(128) NULL,
 expires_at DATETIME NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 paid_at DATETIME NULL,
 UNIQUE KEY uq_payment_authority(provider,authority),
 INDEX idx_payment_booking(booking_id,id),
 INDEX idx_payment_expiry(status,expires_at),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(customer_id) REFERENCES users(id),
 FOREIGN KEY(slot_id) REFERENCES slots(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(provider_owner_id) REFERENCES organizations(id),
 CHECK(deposit_percent BETWEEN 1 AND 100),
 CHECK(payable_irr>0 AND payable_irr<=total_irr)
) ENGINE=InnoDB;

-- Immutable bank observations, including verified responses from
-- callbacks that lost their lease while an external request was in flight.
CREATE TABLE booking_payment_verification_evidence (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 verification_claim CHAR(32) NOT NULL,
 provider_reference VARCHAR(128) NOT NULL,
 observed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(payment_id) REFERENCES booking_payment_intents(id),
 UNIQUE KEY uq_verification_attempt(payment_id,verification_claim),
 INDEX idx_verification_payment(payment_id,observed_at)
) ENGINE=InnoDB;

CREATE TABLE booking_payment_reconciliation_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('closed-unpaid','refund-required') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(255) NOT NULL,
 previous_status ENUM('review','awaiting') NOT NULL,
 capacity_reserved_before TINYINT UNSIGNED NOT NULL,
 slot_id BIGINT UNSIGNED NOT NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment_reconciliation_payment(payment_id),
 INDEX idx_payment_reconcile_org(organization_id,decided_at,id),
 INDEX idx_payment_reconcile_actor(decided_by,decided_at),
 FOREIGN KEY (payment_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 FOREIGN KEY (slot_id) REFERENCES slots(id) ON DELETE RESTRICT,
 FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK (capacity_reserved_before IN (0,1)),
 CHECK (CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500),
 CHECK (CHAR_LENGTH(TRIM(evidence_reference)) BETWEEN 1 AND 255)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_payment_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 external_reference VARCHAR(128) NOT NULL,
 reason VARCHAR(500) NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_refund_reference(payment_id,external_reference),
 FOREIGN KEY(payment_id) REFERENCES booking_payment_intents(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;

CREATE TABLE booking_refund_obligations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason ENUM('booking_cancellation','cross_unit_tariff_difference','verified_payment_reconciliation') NOT NULL,
 status ENUM('awaiting_bank_details','ready_for_payment','paid','cancelled') NOT NULL DEFAULT 'awaiting_bank_details',
 external_reference VARCHAR(128) NULL,
 proof_reference VARCHAR(500) NULL,
 paid_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_refund_obligation_payment (payment_id,status),
 KEY idx_refund_obligation_queue (organization_id,status,created_at),
 CONSTRAINT fk_refund_obligation_payment FOREIGN KEY (payment_id) REFERENCES booking_payment_intents(id),
 CONSTRAINT fk_refund_obligation_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
 CONSTRAINT fk_refund_obligation_org FOREIGN KEY (organization_id) REFERENCES organizations(id),
 CHECK (amount_irr > 0),
 CHECK (status <> 'paid' OR (external_reference IS NOT NULL AND external_reference <> '' AND proof_reference IS NOT NULL AND proof_reference <> '' AND paid_at IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE customer_refund_bank_accounts (
 customer_id BIGINT UNSIGNED NOT NULL,
 organization_id BIGINT UNSIGNED NOT NULL,
 encrypted_iban TEXT NOT NULL,
 iban_last4 CHAR(4) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(customer_id,organization_id),
 KEY idx_refund_bank_org(organization_id,customer_id),
 FOREIGN KEY(customer_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE booking_receptions (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 attendance ENUM('waiting','arrived','serving','completed','no_show') NOT NULL DEFAULT 'waiting',
 service_fee_irr BIGINT UNSIGNED NOT NULL,
 arrived_at DATETIME NULL,
 closed_at DATETIME NULL,
 updated_by BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE reception_payment_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 method ENUM('pos','transfer') NOT NULL,
 label VARCHAR(150) NOT NULL,
 destination_identifier VARCHAR(80) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_reception_destination(organization_id,method,destination_identifier),
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;

CREATE TABLE reception_discounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;

CREATE TABLE reception_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 method ENUM('cash','pos','transfer') NOT NULL,
 account_id BIGINT UNSIGNED NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 transaction_reference VARCHAR(128) NULL,
 bank_reference VARCHAR(128) NULL,
 paid_at DATETIME NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_token CHAR(64) NOT NULL UNIQUE,
 UNIQUE KEY uq_receipt_reference(account_id,transaction_reference,paid_at),
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0),
 CHECK((method='cash' AND account_id IS NULL) OR (method IN ('pos','transfer') AND account_id IS NOT NULL AND transaction_reference IS NOT NULL AND CHAR_LENGTH(transaction_reference)>0))
) ENGINE=InnoDB;

CREATE TABLE reception_receipt_corrections (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 request_token CHAR(64) NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 approved_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_manual_receipt_correction_token(request_token),
 INDEX idx_manual_receipt_corrections_receipt(receipt_id,id),
 FOREIGN KEY(receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY(requested_by) REFERENCES users(id),
 FOREIGN KEY(approved_by) REFERENCES users(id),
 CHECK (amount_irr>0)
) ENGINE=InnoDB;

CREATE TABLE reception_receipt_reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('accepted','rejected') NOT NULL,
 reviewed_by BIGINT UNSIGNED NOT NULL,
 evidence_reference VARCHAR(128) NULL,
 reason VARCHAR(500) NOT NULL,
 reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reception_receipt_review(receipt_id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (reviewed_by) REFERENCES users(id),
 CHECK (CHAR_LENGTH(reason)>0),
 CHECK (decision='rejected' OR (evidence_reference IS NOT NULL AND CHAR_LENGTH(evidence_reference)>0))
) ENGINE=InnoDB;

CREATE TABLE reception_statement_imports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 source_label VARCHAR(128) NOT NULL,
 file_sha256 CHAR(64) NOT NULL,
 line_count INT UNSIGNED NOT NULL DEFAULT 0,
 imported_by BIGINT UNSIGNED NOT NULL,
 imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reception_statement_file(organization_id,account_id,file_sha256),
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 FOREIGN KEY (account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY (imported_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE reception_statement_lines (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 import_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 line_number INT UNSIGNED NOT NULL,
 external_id VARCHAR(128) NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 direction ENUM('credit','debit') NOT NULL DEFAULT 'credit',
 posted_at DATETIME NOT NULL,
 description VARCHAR(500) NULL,
 receipt_id BIGINT UNSIGNED NULL,
 payment_intent_id BIGINT UNSIGNED NULL,
 refund_obligation_id BIGINT UNSIGNED NULL,
 match_status ENUM('unmatched','matched','ambiguous') NOT NULL DEFAULT 'unmatched',
 matched_by BIGINT UNSIGNED NULL,
 matched_at DATETIME NULL,
 auto_reconciled_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_statement_import_line(import_id,line_number),
 UNIQUE KEY uq_statement_external(account_id,external_id),
 UNIQUE KEY uq_statement_receipt(receipt_id),
 UNIQUE KEY uq_statement_payment_intent(payment_intent_id),
 UNIQUE KEY uq_statement_refund_obligation(refund_obligation_id),
 INDEX idx_statement_match(account_id,match_status),
 INDEX idx_statement_auto_reconcile(match_status,auto_reconciled_at,id),
 INDEX idx_statement_direction(account_id,direction,match_status),
 FOREIGN KEY (import_id) REFERENCES reception_statement_imports(id),
 FOREIGN KEY (account_id) REFERENCES reception_payment_accounts(id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (payment_intent_id) REFERENCES booking_payment_intents(id),
 FOREIGN KEY (refund_obligation_id) REFERENCES booking_refund_obligations(id),
 FOREIGN KEY (matched_by) REFERENCES users(id),
 CHECK (amount_irr>0),
 CHECK (receipt_id IS NULL OR payment_intent_id IS NULL),
 CHECK (receipt_id IS NULL OR refund_obligation_id IS NULL),
 CHECK (payment_intent_id IS NULL OR refund_obligation_id IS NULL)
) ENGINE=InnoDB;

CREATE TABLE reception_statement_dispute_decisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 statement_line_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('investigate','unmatched_final','manual_link','manual_payment_link','manual_refund_link') NOT NULL,
 receipt_id BIGINT UNSIGNED NULL,
 payment_intent_id BIGINT UNSIGNED NULL,
 refund_obligation_id BIGINT UNSIGNED NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(128) NOT NULL,
 decided_by BIGINT UNSIGNED NOT NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_statement_dispute_decision(statement_line_id),
 UNIQUE KEY uq_statement_dispute_receipt(receipt_id),
 UNIQUE KEY uq_statement_dispute_payment(payment_intent_id),
 UNIQUE KEY uq_statement_dispute_refund(refund_obligation_id),
 FOREIGN KEY (statement_line_id) REFERENCES reception_statement_lines(id),
 FOREIGN KEY (receipt_id) REFERENCES reception_receipts(id),
 FOREIGN KEY (payment_intent_id) REFERENCES booking_payment_intents(id),
 FOREIGN KEY (refund_obligation_id) REFERENCES booking_refund_obligations(id),
 FOREIGN KEY (decided_by) REFERENCES users(id),
 CHECK (CHAR_LENGTH(reason)>0),
 CHECK (CHAR_LENGTH(evidence_reference)>0),
 CHECK ((decision='manual_link' AND receipt_id IS NOT NULL) OR
        (decision<>'manual_link' AND receipt_id IS NULL)),
 CHECK ((decision='manual_payment_link' AND payment_intent_id IS NOT NULL AND receipt_id IS NULL AND refund_obligation_id IS NULL) OR
        (decision<>'manual_payment_link' AND payment_intent_id IS NULL)),
 CHECK ((decision='manual_refund_link' AND refund_obligation_id IS NOT NULL AND receipt_id IS NULL AND payment_intent_id IS NULL) OR
        (decision<>'manual_refund_link' AND refund_obligation_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE service_providers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(180) NOT NULL,
 job_title VARCHAR(150) NOT NULL DEFAULT '',
 location_label VARCHAR(250) NOT NULL DEFAULT '',
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 UNIQUE KEY uq_provider_org_id(organization_id,id),
 INDEX idx_provider_org(organization_id,active)
) ENGINE=InnoDB;

-- A unit's professional specialties are distinct from the service catalog.
-- A provider may hold several specialties; the name is scoped to its unit.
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

CREATE TABLE booking_move_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 old_slot_id BIGINT UNSIGNED NOT NULL,
 new_slot_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 FOREIGN KEY (booking_id) REFERENCES bookings(id),
 FOREIGN KEY (old_slot_id) REFERENCES slots(id),
 FOREIGN KEY (new_slot_id) REFERENCES slots(id),
 FOREIGN KEY (provider_id) REFERENCES service_providers(id),
 FOREIGN KEY (changed_by) REFERENCES users(id),
 INDEX idx_move_history_booking (booking_id,id),
 INDEX idx_move_history_org (organization_id,changed_at)
) ENGINE=InnoDB;



CREATE TABLE booking_provider_assignments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 provider_name VARCHAR(180) NOT NULL,
 provider_title VARCHAR(150) NOT NULL,
 location_label VARCHAR(250) NOT NULL,
 unit_name VARCHAR(150) NOT NULL,
 company_name VARCHAR(150) NOT NULL,
 assigned_by BIGINT UNSIGNED NOT NULL,
 previous_provider_id BIGINT UNSIGNED NULL,
 reason VARCHAR(500) NULL,
 customer_consent_recorded TINYINT(1) NOT NULL DEFAULT 0,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 FOREIGN KEY(assigned_by) REFERENCES users(id),
 INDEX idx_assignment_booking(booking_id,id),
 INDEX idx_assignment_previous_provider(previous_provider_id),
 CONSTRAINT chk_booking_provider_assignment_reason CHECK(previous_provider_id IS NULL OR (reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)),
 CONSTRAINT chk_booking_provider_assignment_consent CHECK(customer_consent_recorded IN (0,1))
) ENGINE=InnoDB;

CREATE TABLE issued_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receipt_number CHAR(32) NOT NULL UNIQUE,
 booking_id BIGINT UNSIGNED NOT NULL,
 receipt_type ENUM('booking','payment','settlement','refund','change','cancellation') NOT NULL,
 snapshot_json JSON NOT NULL,
 issued_by BIGINT UNSIGNED NULL,
 issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(issued_by) REFERENCES users(id),
 INDEX idx_receipt_booking(booking_id,id)
) ENGINE=InnoDB;

CREATE TABLE provider_weekly_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_week(provider_id,weekday),
 CHECK(weekday BETWEEN 0 AND 6),
 CHECK(end_time>start_time),
 CHECK(capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;
CREATE TABLE provider_date_openings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 opening_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 note VARCHAR(250) NOT NULL DEFAULT '',
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_date_openings(provider_id,opening_date,start_time),
 CHECK(end_time>start_time),
 CHECK(capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;
CREATE TABLE provider_absences (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider_id BIGINT UNSIGNED NOT NULL,
 absence_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 reason VARCHAR(250) NOT NULL DEFAULT '',
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX idx_provider_absence(provider_id,absence_date),
 CHECK(end_time>start_time)
) ENGINE=InnoDB;

CREATE TABLE organization_scheduling_policy (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 horizon_value SMALLINT UNSIGNED NOT NULL DEFAULT 90,
 horizon_unit ENUM('hour','day','week','month') NOT NULL DEFAULT 'day',
 minimum_notice_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 gap_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(horizon_value BETWEEN 1 AND 8760),
 CHECK(gap_minutes<=240)
) ENGINE=InnoDB;

CREATE TABLE reception_account_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 child_policy ENUM('central','independent','mixed') NOT NULL DEFAULT 'independent',
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB;

CREATE TABLE reception_discount_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 max_percent TINYINT UNSIGNED NOT NULL DEFAULT 100,
 direct_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(max_percent<=100),
 CONSTRAINT chk_discount_direct_cap CHECK(direct_percent<=max_percent)
) ENGINE=InnoDB;
ALTER TABLE reception_discounts ADD request_token CHAR(64) NULL UNIQUE;

CREATE TABLE reception_discount_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 requested_irr BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(500) NOT NULL,
 request_token CHAR(64) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME NULL,
 decision_reason VARCHAR(500) NULL,
 applied_discount_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_discount_request_token(request_token),
 INDEX idx_discount_pending(organization_id,status,created_at),
 INDEX idx_discount_booking(booking_id,status),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(booking_id) REFERENCES booking_receptions(booking_id),
 FOREIGN KEY(requested_by) REFERENCES users(id),
 FOREIGN KEY(decided_by) REFERENCES users(id),
 FOREIGN KEY(applied_discount_id) REFERENCES reception_discounts(id),
 CHECK(requested_irr>0),
 CHECK(
    (status='pending' AND decided_by IS NULL AND decided_at IS NULL AND applied_discount_id IS NULL)
 OR (status='rejected' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND applied_discount_id IS NULL)
 OR (status='approved' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND applied_discount_id IS NOT NULL)
 )
) ENGINE=InnoDB;

CREATE TABLE organization_tariffs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 valid_from DATE NOT NULL,
 valid_to DATE NOT NULL,
 weekday TINYINT UNSIGNED NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 fee_irr BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX ix_tariff_lookup(organization_id,valid_from,valid_to,id),
 CHECK(valid_from<=valid_to),
 CHECK(weekday IS NULL OR weekday<=6),
 CHECK(start_time<end_time)
) ENGINE=InnoDB;

CREATE TABLE queue_tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NULL,
 public_number CHAR(12) NOT NULL UNIQUE,
 status ENUM('waiting','called','serving','finished','missed') NOT NULL DEFAULT 'waiting',
 queued_at DATETIME NOT NULL,
 called_at DATETIME NULL,
 started_at DATETIME NULL,
 finished_at DATETIME NULL,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 INDEX ix_queue_scope(organization_id,provider_id,status,queued_at,id)
) ENGINE=InnoDB;
CREATE TABLE queue_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ticket_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(24) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 occurred_at DATETIME NOT NULL,
 FOREIGN KEY(ticket_id) REFERENCES queue_tickets(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 INDEX ix_queue_event(ticket_id,id)
) ENGINE=InnoDB;

CREATE TABLE queue_displays (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 mode ENUM('grid','slide','hybrid','single') NOT NULL DEFAULT 'grid',
 refresh_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 5,
 slide_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 10,
 announcement_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 8,
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(refresh_seconds BETWEEN 2 AND 60),
 CHECK(slide_seconds BETWEEN 5 AND 60),
 CHECK(announcement_seconds BETWEEN 3 AND 30)
) ENGINE=InnoDB;
CREATE TABLE queue_display_providers (
 display_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 sort_order INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(display_id,provider_id),
 FOREIGN KEY(display_id) REFERENCES queue_displays(id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id)
) ENGINE=InnoDB;

ALTER TABLE organizations ADD COLUMN valid_from DATE NULL, ADD COLUMN valid_until DATE NULL, ADD COLUMN manual_enabled TINYINT(1) NOT NULL DEFAULT 1;
UPDATE organizations SET manual_enabled=is_active;
ALTER TABLE organizations ADD CONSTRAINT chk_org_validity CHECK(valid_until IS NULL OR valid_from IS NULL OR valid_until>=valid_from);

CREATE TABLE subscription_plans (
 months TINYINT UNSIGNED PRIMARY KEY,
 price_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 0,
 CHECK(months IN (1,3,6,12))
) ENGINE=InnoDB;
INSERT INTO subscription_plans(months) VALUES(1),(3),(6),(12);
CREATE TABLE subscription_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 months TINYINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 token CHAR(64) NOT NULL UNIQUE,
 merchant_snapshot TEXT NOT NULL,
 authority CHAR(36) NULL UNIQUE,
 provider_reference VARCHAR(128) NULL UNIQUE,
 status ENUM('requesting','awaiting','review','paid') NOT NULL DEFAULT 'requesting',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 paid_at DATETIME NULL,
 previous_until DATE NULL,
 extended_until DATE NULL,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(months) REFERENCES subscription_plans(months),
 CHECK(amount_irr>0)
) ENGINE=InnoDB;

UPDATE organizations SET is_active=manual_enabled WHERE is_active<>manual_enabled;

ALTER TABLE subscription_payments MODIFY status ENUM('requesting','awaiting','review','paid','closed') NOT NULL DEFAULT 'requesting', ADD COLUMN last_attempt_at DATETIME NULL, ADD INDEX idx_subscription_recovery(status,last_attempt_at,id);

CREATE TABLE subscription_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_id BIGINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 external_reference VARCHAR(128) NOT NULL,
 reason VARCHAR(250) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_subscription_refund_reference(payment_id,external_reference),
 FOREIGN KEY(payment_id) REFERENCES subscription_payments(id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 CHECK(amount_irr>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE organization_breaks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NULL,
 break_date DATE NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 title VARCHAR(150) NOT NULL,
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX idx_break_scope(organization_id,break_date,weekday),
 CHECK ((weekday IS NOT NULL AND weekday<=6 AND break_date IS NULL) OR (weekday IS NULL AND break_date IS NOT NULL)),
 CHECK (start_time<end_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscription_receipts (
 payment_id BIGINT UNSIGNED PRIMARY KEY,
 company_name VARCHAR(150) NOT NULL,
 months TINYINT UNSIGNED NOT NULL,
 amount_irr BIGINT UNSIGNED NOT NULL,
 provider_reference VARCHAR(128) NOT NULL,
 paid_at DATETIME NOT NULL,
 previous_until DATE NULL,
 extended_until DATE NULL,
 captured_at DATETIME NOT NULL,
 historical_backfill TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY(payment_id) REFERENCES subscription_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_types (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 service_code VARCHAR(64) NULL,
 duration_minutes SMALLINT UNSIGNED NOT NULL,
 fee_irr BIGINT UNSIGNED NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_service_name(organization_id,name),
 UNIQUE KEY uq_service_code(organization_id,service_code),
 UNIQUE KEY uq_service_scoped(organization_id,id),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),
 CHECK(duration_minutes BETWEEN 5 AND 240),
 CHECK(fee_irr<=1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- M04/M11: append-only history for service catalog values used by automatic matching.
CREATE TABLE service_type_change_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 previous_name VARCHAR(150) NULL,
 new_name VARCHAR(150) NOT NULL,
 previous_service_code VARCHAR(64) NULL,
 new_service_code VARCHAR(64) NULL,
 previous_duration_minutes SMALLINT UNSIGNED NULL,
 new_duration_minutes SMALLINT UNSIGNED NOT NULL,
 previous_fee_irr BIGINT UNSIGNED NULL,
 new_fee_irr BIGINT UNSIGNED NOT NULL,
 previous_active TINYINT(1) NULL,
 new_active TINYINT(1) NOT NULL,
 change_type ENUM('created','updated','enabled','disabled') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_service_type_history_service(organization_id,service_id,changed_at,id),
 KEY idx_service_type_history_actor(changed_by,changed_at),
 CONSTRAINT fk_service_type_history_org
   FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_service_type_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(new_duration_minutes BETWEEN 5 AND 240),
 CHECK(new_fee_irr<=1000000000000),
 CHECK(new_active IN (0,1)),
 CHECK(previous_active IS NULL OR previous_active IN (0,1)),
 CHECK(
   (change_type='created' AND previous_name IS NULL AND previous_duration_minutes IS NULL
      AND previous_fee_irr IS NULL AND previous_active IS NULL
      AND previous_service_code IS NULL
      AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type='updated' AND previous_name IS NOT NULL AND previous_duration_minutes IS NOT NULL
      AND previous_fee_irr IS NOT NULL AND previous_active IS NOT NULL
      AND (NOT (previous_name <=> new_name)
           OR NOT (previous_service_code <=> new_service_code)
           OR previous_duration_minutes<>new_duration_minutes
           OR previous_fee_irr<>new_fee_irr)
      AND previous_active=new_active
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='enabled' AND previous_name=new_name
      AND (previous_service_code <=> new_service_code)
      AND previous_duration_minutes=new_duration_minutes
      AND previous_fee_irr=new_fee_irr
      AND previous_active=0 AND new_active=1
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='disabled' AND previous_name=new_name
      AND (previous_service_code <=> new_service_code)
      AND previous_duration_minutes=new_duration_minutes
      AND previous_fee_irr=new_fee_irr
      AND previous_active=1 AND new_active=0
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE provider_services (
 provider_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 fee_override_irr BIGINT UNSIGNED NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 PRIMARY KEY(provider_id,service_id),
 FOREIGN KEY(provider_id) REFERENCES service_providers(id),
 FOREIGN KEY(service_id) REFERENCES service_types(id),
 CHECK(fee_override_irr<=1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- M04: append-only history for provider/service eligibility and tariff changes.
-- Provider/service IDs are retained as historical values; tenant and actor remain protected.
CREATE TABLE provider_service_assignment_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 provider_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 previous_fee_override_irr BIGINT UNSIGNED NULL,
 new_fee_override_irr BIGINT UNSIGNED NULL,
 previous_active TINYINT(1) NULL,
 new_active TINYINT(1) NOT NULL,
 change_type ENUM('created','updated') NOT NULL,
 reason VARCHAR(500) NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_provider_service_history_pair(organization_id,provider_id,service_id,changed_at,id),
 KEY idx_provider_service_history_actor(changed_by,changed_at),
 CONSTRAINT fk_provider_service_history_org
   FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 CONSTRAINT fk_provider_service_history_actor
   FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(new_active IN (0,1)),
 CHECK(previous_active IS NULL OR previous_active IN (0,1)),
 CHECK(
   (change_type='created' AND previous_active IS NULL
      AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type='updated' AND previous_active IS NOT NULL
      AND (NOT (previous_fee_override_irr <=> new_fee_override_irr)
           OR previous_active<>new_active)
      AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
 UNIQUE KEY uq_org_service_mapping(source_organization_id,source_service_id,destination_organization_id),
 KEY idx_destination_service_mapping(destination_organization_id,destination_service_id),
 FOREIGN KEY(source_organization_id,source_service_id) REFERENCES service_types(organization_id,id),
 FOREIGN KEY(destination_organization_id,destination_service_id) REFERENCES service_types(organization_id,id),
 FOREIGN KEY(source_organization_id) REFERENCES organizations(id),
 FOREIGN KEY(destination_organization_id) REFERENCES organizations(id),
 FOREIGN KEY(created_by) REFERENCES users(id),
 CHECK(source_organization_id<>destination_organization_id)
 ) ENGINE=InnoDB;

-- M11: append-only history for manual cross-unit service mapping changes.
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
      AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
   OR
   (change_type='removed' AND previous_destination_service_id IS NOT NULL
      AND new_destination_service_id IS NULL
      AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 ),
 CONSTRAINT chk_service_mapping_history_reason CHECK(
   (change_type='created' AND (reason IS NULL OR CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500))
   OR
   (change_type IN ('updated','removed') AND reason IS NOT NULL
      AND CHAR_LENGTH(TRIM(reason)) BETWEEN 5 AND 500)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- M04/M05: optional shared rooms, chairs, machines and bays per business unit.
CREATE TABLE bookable_resources (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 resource_type ENUM('chair','room','machine','bay','other') NOT NULL DEFAULT 'other',
 capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_resource_name (organization_id,name),
 UNIQUE KEY uq_resource_scoped (organization_id,id),
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 CHECK (capacity BETWEEN 1 AND 1000)
) ENGINE=InnoDB;

-- Optional independent weekly windows: absent rows keep the parent unit schedule.
CREATE TABLE resource_weekly_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 UNIQUE KEY uq_resource_week_window (resource_id,weekday,start_time,end_time),
 KEY idx_resource_weekday (resource_id,weekday),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (weekday BETWEEN 0 AND 6),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;

CREATE TABLE resource_date_openings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 opening_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 note VARCHAR(250) NOT NULL DEFAULT '',
 KEY idx_resource_open_date (resource_id,opening_date,start_time,end_time),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;

CREATE TABLE resource_absences (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 absence_date DATE NOT NULL,
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 reason VARCHAR(250) NOT NULL DEFAULT '',
 KEY idx_resource_absence (resource_id,absence_date,start_time,end_time),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 CHECK (end_time > start_time)
) ENGINE=InnoDB;

CREATE TABLE resource_services (
 organization_id BIGINT UNSIGNED NOT NULL,
 resource_id BIGINT UNSIGNED NOT NULL,
 service_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (organization_id,resource_id,service_id),
 INDEX idx_resource_service (organization_id,service_id),
 FOREIGN KEY (organization_id,resource_id) REFERENCES bookable_resources(organization_id,id),
 FOREIGN KEY (service_id) REFERENCES service_types(id)
) ENGINE=InnoDB;

-- M04: append-only audit history for manual resource-to-service matching changes.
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
) ENGINE=InnoDB;

-- P0-04: immutable audit snapshot for a completed cross-unit booking transfer.
-- Original payment intents remain owned by their original organization; this table
-- records the operational and tariff transition without rewriting financial proofs.
CREATE TABLE booking_cross_unit_transfer_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transfer_reference CHAR(64) NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    source_organization_id BIGINT UNSIGNED NOT NULL,
    destination_organization_id BIGINT UNSIGNED NOT NULL,
    source_slot_id BIGINT UNSIGNED NOT NULL,
    destination_slot_id BIGINT UNSIGNED NOT NULL,
    source_service_id BIGINT UNSIGNED NULL,
    destination_service_id BIGINT UNSIGNED NULL,
    source_provider_id BIGINT UNSIGNED NULL,
    destination_provider_id BIGINT UNSIGNED NULL,
    source_resource_id BIGINT UNSIGNED NULL,
    destination_resource_id BIGINT UNSIGNED NULL,
    source_fee_irr BIGINT UNSIGNED NOT NULL,
    destination_fee_irr BIGINT UNSIGNED NOT NULL,
    tariff_difference_irr BIGINT NOT NULL,
    verified_paid_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
    top_up_required_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
    refund_required_irr BIGINT UNSIGNED NOT NULL DEFAULT 0,
    service_match_method ENUM('manual','code','name') NOT NULL,
    provider_selection_method ENUM('automatic','manual') NOT NULL,
    resource_selection_method ENUM('not_required','automatic','manual') NOT NULL DEFAULT 'not_required',
    customer_consent_recorded TINYINT(1) NOT NULL DEFAULT 0,
    changed_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cross_unit_transfer_reference (transfer_reference),
    KEY idx_cross_unit_transfer_booking (booking_id,id),
    KEY idx_cross_unit_transfer_source (source_organization_id,created_at),
    KEY idx_cross_unit_transfer_destination (destination_organization_id,created_at),
    CONSTRAINT fk_cross_transfer_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
    CONSTRAINT fk_cross_transfer_source_org FOREIGN KEY (source_organization_id) REFERENCES organizations(id),
    CONSTRAINT fk_cross_transfer_destination_org FOREIGN KEY (destination_organization_id) REFERENCES organizations(id),
    CONSTRAINT fk_cross_transfer_source_slot FOREIGN KEY (source_slot_id) REFERENCES slots(id),
    CONSTRAINT fk_cross_transfer_destination_slot FOREIGN KEY (destination_slot_id) REFERENCES slots(id),
    CONSTRAINT fk_cross_transfer_source_service FOREIGN KEY (source_service_id) REFERENCES service_types(id),
    CONSTRAINT fk_cross_transfer_destination_service FOREIGN KEY (destination_service_id) REFERENCES service_types(id),
    CONSTRAINT fk_cross_transfer_source_provider FOREIGN KEY (source_provider_id) REFERENCES service_providers(id),
    CONSTRAINT fk_cross_transfer_destination_provider FOREIGN KEY (destination_provider_id) REFERENCES service_providers(id),
    CONSTRAINT fk_cross_transfer_source_resource FOREIGN KEY (source_resource_id) REFERENCES bookable_resources(id),
    CONSTRAINT fk_cross_transfer_destination_resource FOREIGN KEY (destination_resource_id) REFERENCES bookable_resources(id),
    CONSTRAINT fk_cross_transfer_actor FOREIGN KEY (changed_by) REFERENCES users(id),
    CHECK (source_organization_id <> destination_organization_id),
    CHECK (customer_consent_recorded IN (0,1)),
    CHECK (tariff_difference_irr = CAST(destination_fee_irr AS SIGNED) - CAST(source_fee_irr AS SIGNED)),
    CHECK (top_up_required_irr = GREATEST(CAST(destination_fee_irr AS SIGNED) - CAST(verified_paid_irr AS SIGNED), 0)),
    CHECK (refund_required_irr = GREATEST(CAST(verified_paid_irr AS SIGNED) - CAST(destination_fee_irr AS SIGNED), 0))
) ENGINE=InnoDB;



ALTER TABLE bookings
 ADD COLUMN resource_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_booking_resource FOREIGN KEY (resource_id) REFERENCES bookable_resources(id);
ALTER TABLE booking_payment_intents
 ADD COLUMN resource_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_payment_resource FOREIGN KEY (resource_id) REFERENCES bookable_resources(id);

-- M06/M04: manager-controlled resource assignment audit history.
CREATE TABLE booking_resource_assignment_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 previous_resource_id BIGINT UNSIGNED NULL,
 new_resource_id BIGINT UNSIGNED NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 selection_method ENUM('manual','automatic') NOT NULL DEFAULT 'manual',
 reason VARCHAR(500) NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_resource_assignment_booking (booking_id,id),
 KEY idx_resource_assignment_org (organization_id,changed_at),
 FOREIGN KEY (organization_id) REFERENCES organizations(id),
 FOREIGN KEY (booking_id) REFERENCES bookings(id),
 FOREIGN KEY (previous_resource_id) REFERENCES bookable_resources(id),
 FOREIGN KEY (new_resource_id) REFERENCES bookable_resources(id),
 FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

ALTER TABLE bookings
 ADD CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES service_types(id),
 ADD CONSTRAINT fk_booking_provider FOREIGN KEY (provider_id) REFERENCES service_providers(id);
ALTER TABLE booking_payment_intents
 ADD CONSTRAINT fk_payment_service FOREIGN KEY (service_id) REFERENCES service_types(id),
 ADD CONSTRAINT fk_payment_provider FOREIGN KEY (provider_id) REFERENCES service_providers(id);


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

CREATE TABLE organization_referral_policies (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 enabled TINYINT(1) NOT NULL DEFAULT 0,
 allow_single TINYINT(1) NOT NULL DEFAULT 0,
 allow_group TINYINT(1) NOT NULL DEFAULT 0,
 allow_direct TINYINT(1) NOT NULL DEFAULT 0,
 allow_consent TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- M12: manual reception booking is a normal, capacity-owning reservation.
-- The unique token makes operator retries idempotent; all rows are created in
-- the same organization-locked transaction as the booking and optional admit.
CREATE TABLE reception_walkin_bookings (
 booking_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_token CHAR(64) NOT NULL UNIQUE,
 arrived_on_create TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE RESTRICT,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE RESTRICT,
 FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_walkin_org_created(organization_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- M10: append-only audit trail for correcting exact automatic statement matches.
-- Imported statement evidence remains untouched; only the reconciliation pointer changes.
CREATE TABLE reception_statement_match_revisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 statement_line_id BIGINT UNSIGNED NOT NULL,
 previous_receipt_id BIGINT UNSIGNED NULL,
 previous_payment_intent_id BIGINT UNSIGNED NULL,
 previous_refund_obligation_id BIGINT UNSIGNED NULL,
 new_receipt_id BIGINT UNSIGNED NULL,
 new_payment_intent_id BIGINT UNSIGNED NULL,
 new_refund_obligation_id BIGINT UNSIGNED NULL,
 previous_match_status ENUM('matched','unmatched','ambiguous') NOT NULL,
 previous_matched_by BIGINT UNSIGNED NULL,
 previous_matched_at DATETIME NULL,
 new_match_status ENUM('matched','unmatched') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence_reference VARCHAR(128) NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_statement_match_revision_line(statement_line_id,id),
 KEY idx_statement_match_revision_actor(changed_by,changed_at),
 FOREIGN KEY(statement_line_id) REFERENCES reception_statement_lines(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_receipt_id) REFERENCES reception_receipts(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_payment_intent_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 FOREIGN KEY(new_receipt_id) REFERENCES reception_receipts(id) ON DELETE RESTRICT,
 FOREIGN KEY(new_payment_intent_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY(new_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_matched_by) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(CHAR_LENGTH(reason)>0),
 CHECK(CHAR_LENGTH(evidence_reference)>0),
 CHECK((previous_receipt_id IS NULL OR previous_payment_intent_id IS NULL)
   AND (previous_receipt_id IS NULL OR previous_refund_obligation_id IS NULL)
   AND (previous_payment_intent_id IS NULL OR previous_refund_obligation_id IS NULL)
   AND (new_receipt_id IS NULL OR new_payment_intent_id IS NULL)
   AND (new_receipt_id IS NULL OR new_refund_obligation_id IS NULL)
   AND (new_payment_intent_id IS NULL OR new_refund_obligation_id IS NULL)),
 CHECK((new_match_status='matched' AND (new_receipt_id IS NOT NULL OR new_payment_intent_id IS NOT NULL OR new_refund_obligation_id IS NOT NULL))
   OR (new_match_status='unmatched' AND new_receipt_id IS NULL AND new_payment_intent_id IS NULL AND new_refund_obligation_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- M10: append-only audit history for reopening a manually reviewed statement discrepancy.
-- The active decision row is removed only after its complete prior state is recorded here.
CREATE TABLE reception_statement_dispute_revisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 statement_line_id BIGINT UNSIGNED NOT NULL,
 previous_decision_id BIGINT UNSIGNED NOT NULL,
 previous_decision ENUM('investigate','unmatched_final','manual_link','manual_payment_link','manual_refund_link') NOT NULL,
 previous_receipt_id BIGINT UNSIGNED NULL,
 previous_payment_intent_id BIGINT UNSIGNED NULL,
 previous_refund_obligation_id BIGINT UNSIGNED NULL,
 previous_reason VARCHAR(500) NOT NULL,
 previous_evidence_reference VARCHAR(128) NOT NULL,
 previous_decided_by BIGINT UNSIGNED NOT NULL,
 previous_decided_at DATETIME NOT NULL,
 reopen_reason VARCHAR(500) NOT NULL,
 reopen_evidence_reference VARCHAR(128) NOT NULL,
 reopened_by BIGINT UNSIGNED NOT NULL,
 reopened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_statement_dispute_revision_line(statement_line_id,id),
 KEY idx_statement_dispute_revision_actor(reopened_by,reopened_at),
 FOREIGN KEY(statement_line_id) REFERENCES reception_statement_lines(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_receipt_id) REFERENCES reception_receipts(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_payment_intent_id) REFERENCES booking_payment_intents(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_refund_obligation_id) REFERENCES booking_refund_obligations(id) ON DELETE RESTRICT,
 FOREIGN KEY(previous_decided_by) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(reopened_by) REFERENCES users(id) ON DELETE RESTRICT,
 CHECK(CHAR_LENGTH(previous_reason)>0),
 CHECK(CHAR_LENGTH(previous_evidence_reference)>0),
 CHECK(CHAR_LENGTH(reopen_reason)>0),
 CHECK(CHAR_LENGTH(reopen_evidence_reference)>0),
 CHECK((previous_receipt_id IS NULL OR previous_payment_intent_id IS NULL)
   AND (previous_receipt_id IS NULL OR previous_refund_obligation_id IS NULL)
   AND (previous_payment_intent_id IS NULL OR previous_refund_obligation_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
