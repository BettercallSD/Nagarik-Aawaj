<?php

declare(strict_types=1);

namespace App\Models;

final class LoginAttempt extends Model
{
    public const WINDOW_MINUTES = 15;

    private const MAX_PER_ACCOUNT = 5;
    private const MAX_PER_IP = 50; // higher, because a whole campus can share one address

    public static function isBlocked(string $email, string $ip): bool
    {
        $counts = self::select(
            'SELECT COUNT(*) AS from_ip, COALESCE(SUM(email = ?), 0) AS for_account
             FROM login_attempts
             WHERE ip_address = ? AND created_at > NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE',
            [$email, $ip]
        )[0];

        return $counts['for_account'] >= self::MAX_PER_ACCOUNT || $counts['from_ip'] >= self::MAX_PER_IP;
    }

    public static function record(string $email, string $ip): void
    {
        self::run('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)', [$email, $ip]);
    }

    /** After a password reset the account's lockout ends, from every address. */
    public static function clearAccount(string $email): void
    {
        self::run('DELETE FROM login_attempts WHERE email = ?', [$email]);
    }

    public static function clear(string $email, string $ip): void
    {
        self::run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
    }
}
