<?php
declare(strict_types=1);
function passwordFingerprint(string $hash): string {return hash('sha256',$hash);}
function currentUser(?\Queue\Infrastructure\Database $database = null): ?array
{
    $session = \Queue\Domain\AccountSession::fromArray($_SESSION ?? []);
    if (!$session) {
        unset($_SESSION['user_id'], $_SESSION['password_fingerprint'], $_SESSION['session_version'], $_SESSION['last_activity']);
        return null;
    }
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    $account = $identityRepository->sessionAccount($session->userId);
    if (!$account || !$session->accepts($account, time())) {
        unset($_SESSION['user_id'], $_SESSION['password_fingerprint'], $_SESSION['session_version'], $_SESSION['last_activity']);
        return null;
    }
    $_SESSION['last_activity'] = time();
    unset($account['password_hash']);
    return $account;
}
function requireUser(?\Queue\Infrastructure\Database $database = null): array {
    $user = currentUser($database);
    if (!$user) redirect(route('login'));
    return $user;
}
function superadmin(?\Queue\Infrastructure\Database $database = null): array {
    $user = requireUser($database);
    if ((int)$user['must_change_password'] || !(int)$user['is_superadmin']) abort(403, 'دسترسی ندارید.');
    return $user;
}
function managingOrgs(int $userId, ?\Queue\Infrastructure\Database $database = null): array {
    $user = currentUser($database);
    if (!$user || (int)$user['id'] !== $userId || (int)$user['must_change_password']) return [];
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    if ((int)$user['is_superadmin']) return $identityRepository->allManagedOrganizations();
    return $identityRepository->assignedOrganizations($userId);
}
function canManage(int $orgId, ?\Queue\Infrastructure\Database $database = null): bool {
    $user = currentUser($database);
    if (!$user) return false;
    if ((int)$user['must_change_password']) return false;
    if ((int)$user['is_superadmin']) return true;
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    return $identityRepository->hasManagerAssignment($orgId, (int)$user['id']);
}
function requireManage(int $orgId, ?\Queue\Infrastructure\Database $database = null): array {
    $user = requireUser($database);
    if (!canManage($orgId, $database)) abort(403, 'اجازه مدیریت این مجموعه را ندارید.');
    return $user;
}
function findOrg(int $id, ?\Queue\Infrastructure\Database $database = null): array {
    $database ??= new \Queue\Infrastructure\Database(db());
    $o=(new \Queue\Repository\IdentityRepository($database))->organizationById($id);
    if (!$o) abort(404,'مجموعه پیدا نشد.');
    return $o;
}

function canOperateReception(int $org, ?\Queue\Infrastructure\Database $database = null): bool
{
    $user = currentUser($database);
    if (!$user || (int)$user['must_change_password']) return false;
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    return canManage($org, $database)
        || $identityRepository->hasReceptionOperatorRole($org, (int)$user['id'], 'reception')
        || $identityRepository->hasReceptionOperatorRole($org, (int)$user['id'], 'finance');
}
function canOperateFinance(int $org, ?\Queue\Infrastructure\Database $database = null): bool
{
    $user = currentUser($database);
    if (!$user || (int)$user['must_change_password']) return false;
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    return canManage($org, $database)
        || $identityRepository->hasReceptionOperatorRole($org, (int)$user['id'], 'finance');
}
function requireReception(int $org, ?\Queue\Infrastructure\Database $database = null): array
{
    $user = requireUser($database);
    if (!canOperateReception($org, $database)) abort(403, 'اجازه پذیرش این واحد را ندارید.');
    return $user;
}
function requireFinance(int $org, ?\Queue\Infrastructure\Database $database = null): array
{
    $user = requireUser($database);
    if (!canOperateFinance($org, $database)) abort(403, 'اجازه عملیات مالی این واحد را ندارید.');
    return $user;
}

/** Preserve stable auth/OTP entrypoints while ownership moves into M02. */
function operatorOrganizations(int $user, ?\Queue\Infrastructure\Database $database = null): array {
    $current = currentUser($database);
    if (!$current || (int)$current['id'] !== $user || (int)$current['must_change_password']) return [];
    $identityRepository = $database !== null
        ? new \Queue\Repository\IdentityRepository($database)
        : \Queue\Repository\IdentityRepository::fromCurrentConnection();
    return $identityRepository->operatorOrganizations($user);
}
function otpEnabled(): bool {return (new \Queue\Service\OtpService())->enabled();}
function sendOtp(string $mobile,string $purpose='register'): void {
    (new \Queue\Service\OtpService())->send($mobile,$purpose);
}
function verifyOtp(string $mobile,string $code,string $purpose='register'): void {
    (new \Queue\Service\OtpService())->verify($mobile,$code,$purpose);
}
