<?php
declare(strict_types=1);

namespace Queue\Security;

final class Csrf
{
    public static function token(): string
    {
        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verify(mixed $submitted): bool
    {
        return is_string($submitted) && hash_equals(self::token(), $submitted);
    }
}
