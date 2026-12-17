<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;

final class LoginAttempt extends Model
{
    public static function isBlocked(string $email, string $ip): bool
    {
        $counts = self::select(
            'SELECT COUNT(*) AS from_ip, COALESCE(SUM(email = ?), 0) AS for_account
             FROM login_attempts
             WHERE ip_address = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$email, $ip, Config::get('login_limits.window_minutes')]
        )[0];

        return $counts['for_account'] >= Config::get('login_limits.max_per_account')
            || $counts['from_ip'] >= Config::get('login_limits.max_per_ip');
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
