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
