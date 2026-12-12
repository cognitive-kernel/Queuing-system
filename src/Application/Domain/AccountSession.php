<?php
declare(strict_types=1);

namespace Queue\Domain;

final class AccountSession
{
    public function __construct(
        public readonly int $userId,
        public readonly int $version,
        public readonly string $fingerprint,
        public readonly int $lastActivity
    ) {
    }

    public static function fromArray(array $session): ?self
    {
        if (empty($session['user_id']) || !is_string($session['password_fingerprint'] ?? null)) {
            return null;
        }
        return new self((int)$session['user_id'], (int)($session['session_version'] ?? 0), $session['password_fingerprint'], (int)($session['last_activity'] ?? 0));
    }

    public function accepts(array $account, int $now): bool
    {
        return $this->userId === (int)$account['id']
            && $this->lastActivity > 0
            && $now >= $this->lastActivity
            && $now - $this->lastActivity <= 7200
            && (bool)$account['is_active']
            && (!(bool)$account['must_change_password'] || (bool)$account['recovery_valid'])
            && $this->version === (int)$account['session_version']
            && hash_equals($this->fingerprint, hash('sha256', $account['password_hash']));
    }
}
