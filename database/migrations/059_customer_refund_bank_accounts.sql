-- Store customer refund banking details encrypted per organization.
-- Customers are asked only when a refund is actually owed; later refunds reuse these details.
CREATE TABLE customer_refund_bank_accounts (
    customer_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    encrypted_iban TEXT NOT NULL,
    iban_last4 CHAR(4) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id, organization_id),
    KEY idx_refund_bank_org (organization_id, customer_id),
    CONSTRAINT fk_refund_bank_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_refund_bank_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
