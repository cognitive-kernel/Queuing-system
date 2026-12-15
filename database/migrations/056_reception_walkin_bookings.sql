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
