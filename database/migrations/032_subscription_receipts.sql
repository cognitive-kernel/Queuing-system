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
INSERT INTO subscription_receipts(payment_id,company_name,months,amount_irr,provider_reference,paid_at,previous_until,extended_until,captured_at,historical_backfill)
SELECT p.id,o.name,p.months,p.amount_irr,p.provider_reference,p.paid_at,p.previous_until,p.extended_until,UTC_TIMESTAMP(),1 FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id WHERE p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL;
