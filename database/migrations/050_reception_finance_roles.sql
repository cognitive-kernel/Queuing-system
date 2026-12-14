-- M09/M10: Explicit unit-scoped operator assignments. No legacy role is changed.
-- A manager remains authorized through the existing management assignment.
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
