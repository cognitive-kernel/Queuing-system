<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/repositories/identity.php';
function passwordFingerprint(string $hash): string {return hash('sha256',$hash);}
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    if (time() - (int)($_SESSION['last_activity'] ?? 0) > 7200) {
        unset($_SESSION['user_id']); return null;
    }
    $_SESSION['last_activity'] = time();
    $u = sessionAccount((int)$_SESSION['user_id']);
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
    if (!$user || (int)$user['id'] !== $userId || (int)$user['must_change_password']) return [];
    if ((int)$user['is_superadmin']) return allManagedOrganizations();
    return assignedOrganizations($userId);
}
function canManage(int $orgId): bool {
    $user = currentUser();
    if (!$user) return false;
    if ((int)$user['must_change_password']) return false;
    if ((int)$user['is_superadmin']) return true;
    return hasManagerAssignment($orgId, (int)$user['id']);
}
function requireManage(int $orgId): array {
    $user=requireUser();
    if (!canManage($orgId)) abort(403,'اجازه مدیریت این مجموعه را ندارید.');
    return $user;
}
function findOrg(int $id): array {
    $o=organizationById($id);
    if (!$o) abort(404,'مجموعه پیدا نشد.');
    return $o;
}
