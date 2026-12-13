<?php
declare(strict_types=1);

function sessionAccount(int $id): array|false
{
    return query('SELECT id, username, phone, first_name, last_name, is_superadmin, is_active, password_hash, session_version, must_change_password, (recovery_expires_at IS NOT NULL AND recovery_expires_at > UTC_TIMESTAMP()) AS recovery_valid FROM users WHERE id=?', [$id])->fetch();
}

function allManagedOrganizations(): array
{
    return query('SELECT id, parent_id, name, slug FROM organizations ORDER BY parent_id, name')->fetchAll();
}

function assignedOrganizations(int $id): array
{
    return query("SELECT DISTINCT o.id, o.parent_id, o.name, o.slug FROM organizations o JOIN organization_users ou ON (ou.organization_id=o.id OR ou.organization_id=o.parent_id) LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND COALESCE(p.is_active,1)=1 AND ou.user_id=? AND ou.role='manager' ORDER BY o.name", [$id])->fetchAll();
}

function hasManagerAssignment(int $org, int $id): bool
{
    return (bool)query("SELECT 1 FROM organization_users ou JOIN organizations o ON o.id=? LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.is_active=1 AND COALESCE(p.is_active,1)=1 AND ou.user_id=? AND ou.role='manager' AND (ou.organization_id=o.id OR (o.parent_id IS NOT NULL AND ou.organization_id=o.parent_id)) LIMIT 1", [$org,$id])->fetchColumn();
}

function organizationById(int $id): array|false
{
    return query('SELECT * FROM organizations WHERE id=?', [$id])->fetch();
}
