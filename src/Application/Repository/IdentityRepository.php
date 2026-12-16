<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M02: single owner for session identity and role-scoped reads. */
final class IdentityRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {return new self(new Database(\db()));}

public function sessionAccount(int $id): array|false
{
    return $this->database->query('SELECT id, username, phone, first_name, last_name, is_superadmin, is_active, password_hash, session_version, must_change_password, (recovery_expires_at IS NOT NULL AND recovery_expires_at > UTC_TIMESTAMP()) AS recovery_valid FROM users WHERE id=?', [$id])->fetch();
}

public function allManagedOrganizations(): array
{
    return $this->database->query('SELECT id, parent_id, name, slug FROM organizations ORDER BY parent_id, name')->fetchAll();
}

public function assignedOrganizations(int $id): array
{
    return $this->database->query("SELECT DISTINCT o.id, o.parent_id, o.name, o.slug FROM organizations o JOIN organization_users ou ON (ou.organization_id=o.id OR ou.organization_id=o.parent_id) LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND COALESCE(p.is_active,1)=1 AND ou.user_id=? AND ou.role='manager' ORDER BY o.name", [$id])->fetchAll();
}

public function hasManagerAssignment(int $org, int $id): bool
{
    return (bool)$this->database->query("SELECT 1 FROM organization_users ou JOIN organizations o ON o.id=? LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND COALESCE(p.is_active,1)=1 AND ou.user_id=? AND ou.role='manager' AND (ou.organization_id=o.id OR (o.parent_id IS NOT NULL AND ou.organization_id=o.parent_id)) LIMIT 1", [$org,$id])->fetchColumn();
}

public function organizationById(int $id): array|false
{
    return $this->database->query('SELECT * FROM organizations WHERE id=?', [$id])->fetch();
}

/** Operator roles are explicit, unit-local and never inherited from a parent. */
public function hasReceptionOperatorRole(int $org,int $user,string $role): bool
{
    if (!in_array($role,['reception','finance'],true) || $org<1 || $user<1) return false;
    return (bool)$this->database->query(
        'SELECT 1 FROM reception_operator_roles a
         JOIN organizations o ON o.id=a.organization_id
         LEFT JOIN organizations parent ON parent.id=o.parent_id
         WHERE a.organization_id=? AND a.user_id=? AND a.role=?
           AND o.is_active=1 AND COALESCE(parent.is_active,1)=1
           AND EXISTS(SELECT 1 FROM users u WHERE u.id=a.user_id AND u.is_active=1 AND u.must_change_password=0) LIMIT 1',
        [$org,$user,$role]
    )->fetchColumn();
}

public function operatorOrganizations(int $user): array
{
    return $this->database->query(
        'SELECT DISTINCT o.id,o.parent_id,o.name,o.slug FROM organizations o
         JOIN reception_operator_roles a ON a.organization_id=o.id
         LEFT JOIN organizations p ON p.id=o.parent_id
         JOIN users u ON u.id=a.user_id
         WHERE a.user_id=? AND u.is_active=1 AND u.must_change_password=0
           AND o.is_active=1 AND COALESCE(p.is_active,1)=1 ORDER BY o.name',
        [$user]
    )->fetchAll();
}

}
