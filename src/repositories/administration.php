<?php
declare(strict_types=1);

function isRootOrganization(int $id): bool
{
    return (bool)query('SELECT 1 FROM organizations WHERE id=? AND parent_id IS NULL', [$id])->fetchColumn();
}

function insertOrganization(string $name, string $slug, int $parent): int
{
    query('INSERT INTO organizations(parent_id,name,slug) VALUES(?,?,?)', [$parent ?: null, $name, $slug]);
    return (int)db()->lastInsertId();
}

function insertManagerAccount(string $name, string $first, string $last, string $hash): int
{
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)', [$name,$first,$last,$hash]);
    return (int)db()->lastInsertId();
}

function assignManager(int $id, int $org): void
{
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')", [$id,$org]);
}

function flipOrganizationStatus(int $org): void
{
    query('UPDATE organizations SET is_active=(manual_enabled=0 AND (valid_from IS NULL OR valid_from<=?) AND (valid_until IS NULL OR valid_until>=?)), manual_enabled=1-manual_enabled WHERE id=?', [date('Y-m-d'),date('Y-m-d'),$org]);
}
