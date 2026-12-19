<?php
declare(strict_types=1);
function passwordFingerprint(string $hash): string {return hash('sha256',$hash);}
function currentUser(): ?array
{
    $session = \Queue\Domain\AccountSession::fromArray($_SESSION ?? []);
    if (!$session) {
        unset($_SESSION['user_id'], $_SESSION['password_fingerprint'], $_SESSION['session_version'], $_SESSION['last_activity']);
        return null;
    }
    $account = \Queue\Repository\IdentityRepository::fromCurrentConnection()->sessionAccount($session->userId);
    if (!$account || !$session->accepts($account, time())) {
        unset($_SESSION['user_id'], $_SESSION['password_fingerprint'], $_SESSION['session_version'], $_SESSION['last_activity']);
        return null;
    }
    $_SESSION['last_activity'] = time();
    unset($account['password_hash']);
    return $account;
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
    if ((int)$user['is_superadmin']) return \Queue\Repository\IdentityRepository::fromCurrentConnection()->allManagedOrganizations();
    return \Queue\Repository\IdentityRepository::fromCurrentConnection()->assignedOrganizations($userId);
}
function canManage(int $orgId): bool {
    $user = currentUser();
    if (!$user) return false;
    if ((int)$user['must_change_password']) return false;
    if ((int)$user['is_superadmin']) return true;
    return \Queue\Repository\IdentityRepository::fromCurrentConnection()->hasManagerAssignment($orgId, (int)$user['id']);
}
function requireManage(int $orgId): array {
    $user=requireUser();
    if (!canManage($orgId)) abort(403,'اجازه مدیریت این مجموعه را ندارید.');
    return $user;
}
function findOrg(int $id, ?\Queue\Infrastructure\Database $database = null): array {
    $database ??= new \Queue\Infrastructure\Database(db());
    $o=(new \Queue\Repository\IdentityRepository($database))->organizationById($id);
    if (!$o) abort(404,'مجموعه پیدا نشد.');
    return $o;
}

function canOperateReception(int $org): bool
{
    $user=currentUser();
    if (!$user || (int)$user['must_change_password']) return false;
    return canManage($org)
        || \Queue\Repository\IdentityRepository::fromCurrentConnection()->hasReceptionOperatorRole($org,(int)$user['id'],'reception')
        || \Queue\Repository\IdentityRepository::fromCurrentConnection()->hasReceptionOperatorRole($org,(int)$user['id'],'finance');
}
function canOperateFinance(int $org): bool
{
    $user=currentUser();
    if (!$user || (int)$user['must_change_password']) return false;
    return canManage($org) || \Queue\Repository\IdentityRepository::fromCurrentConnection()->hasReceptionOperatorRole($org,(int)$user['id'],'finance');
}
function requireReception(int $org): array
{
    $user=requireUser();
    if (!canOperateReception($org)) abort(403,'اجازه پذیرش این واحد را ندارید.');
    return $user;
}
function requireFinance(int $org): array
{
    $user=requireUser();
    if (!canOperateFinance($org)) abort(403,'اجازه عملیات مالی این واحد را ندارید.');
    return $user;
}

/** Preserve stable auth/OTP entrypoints while ownership moves into M02. */
function operatorOrganizations(int $user): array {
    return \Queue\Repository\IdentityRepository::fromCurrentConnection()->operatorOrganizations($user);
}
function otpEnabled(): bool {return (new \Queue\Service\OtpService())->enabled();}
function sendOtp(string $mobile,string $purpose='register'): void {
    (new \Queue\Service\OtpService())->send($mobile,$purpose);
}
function verifyOtp(string $mobile,string $code,string $purpose='register'): void {
    (new \Queue\Service\OtpService())->verify($mobile,$code,$purpose);
}
