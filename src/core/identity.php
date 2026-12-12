<?php
declare(strict_types=1);
function passwordFingerprint(string $hash): string {return hash('sha256',$hash);}
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    if (time() - (int)($_SESSION['last_activity'] ?? 0) > 7200) {
        unset($_SESSION['user_id']); return null;
    }
    $_SESSION['last_activity'] = time();
    $u = query('SELECT id, username, phone, first_name, last_name, is_superadmin, is_active, password_hash, session_version, must_change_password, (recovery_expires_at IS NOT NULL AND recovery_expires_at > UTC_TIMESTAMP()) AS recovery_valid FROM users WHERE id=?', [(int)$_SESSION['user_id']])->fetch();
    if(!$u || !(int)$u['is_active'] || ((int)$u['must_change_password'] && !(int)$u['recovery_valid'])){unset($_SESSION['user_id'],$_SESSION['password_fingerprint']);return null;}
    if(!isset($_SESSION['password_fingerprint']) || !hash_equals($_SESSION['password_fingerprint'],passwordFingerprint($u['password_hash']))) {unset($_SESSION['user_id']);return null;}
    if ((int)($_SESSION['session_version'] ?? 0) !== (int)$u['session_version']) { unset($_SESSION['user_id'], $_SESSION['password_fingerprint']); return null; }
    $_SESSION['password_fingerprint']=passwordFingerprint($u['password_hash']);
    unset($u['password_hash']);return $u;
}
function requireUser(): array {
    $user = currentUser();
    if (!$user) redirect(route('login'));
    return $user;
}
function superadmin(): array {
    $user = requireUser();
    if ((int)$user['must_change_password'] || !(int)$user['is_superadmin']) abort(403, 'دسترسی ندارید.');
    return $user;
}
function managingOrgs(int $userId): array {
    $user = currentUser();
    if ($user && (int)$user['is_superadmin']) return query('SELECT id, parent_id, name, slug FROM organizations ORDER BY parent_id, name')->fetchAll();
    return query("SELECT DISTINCT o.id, o.parent_id, o.name, o.slug FROM organizations o
       JOIN organization_users ou ON (ou.organization_id=o.id OR ou.organization_id=o.parent_id)
       WHERE ou.user_id=? AND ou.role='manager' ORDER BY o.name", [$userId])->fetchAll();
}
function canManage(int $orgId): bool {
    $user = currentUser();
    if (!$user) return false;
    if ((int)$user['must_change_password']) return false;
    if ((int)$user['is_superadmin']) return true;
    $st = query("SELECT 1 FROM organization_users ou JOIN organizations o ON o.id=?
       WHERE ou.user_id=? AND ou.role='manager'
       AND (ou.organization_id=o.id OR (o.parent_id IS NOT NULL AND ou.organization_id=o.parent_id))
       LIMIT 1",[$orgId,(int)$user['id']]);
    return (bool)$st->fetchColumn();
}
function requireManage(int $orgId): array {
    $user=requireUser();
    if (!canManage($orgId)) abort(403,'اجازه مدیریت این مجموعه را ندارید.');
    return $user;
}
function findOrg(int $id): array {
    $o=query('SELECT * FROM organizations WHERE id=?',[$id])->fetch();
    if (!$o) abort(404,'مجموعه پیدا نشد.');
    return $o;
}
