<?php

declare(strict_types=1);

namespace App\Models;

final class PasswordReset extends Model
{
    public const VALID_MINUTES = 30;

    private const MAX_PER_ACCOUNT = 3;  // emails per account in 15 minutes
    private const MAX_PER_IP = 20;      // emails from one address in an hour

    public static function tooManyForAccount(int $userId): bool
    {
        return self::count('user_id = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$userId])
            >= self::MAX_PER_ACCOUNT;
    }

    public static function tooManyFromIp(string $ip): bool
    {
        return self::count('requested_ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= self::MAX_PER_IP;
    }

    /** Makes a new link token. Any older unused link for the account stops working. */
    public static function create(int $userId, string $ip): string
    {
        self::run('DELETE FROM password_resets WHERE created_at < NOW() - INTERVAL 1 DAY');
        self::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);

        $token = bin2hex(random_bytes(32));
        self::run(
            'INSERT INTO password_resets (user_id, token_hash, requested_ip, expires_at)
             VALUES (?, ?, ?, NOW() + INTERVAL ' . self::VALID_MINUTES . ' MINUTE)',
            [$userId, hash('sha256', $token), $ip]
        );

        return $token;
    }

    /**
     * Uses up a token and returns its account's id, or null if the token is wrong,
     * expired, already used or for a deactivated account. Marking it used in the
     * same statement that checks it means two requests cannot both use one link.
     */
    public static function claim(string $token): ?int
    {
        $hash = hash('sha256', $token);
        $claimed = self::run(
            'UPDATE password_resets r JOIN users u ON u.id = r.user_id
             SET r.used_at = NOW()
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND u.is_active = 1',
            [$hash]
        )->rowCount();

        if ($claimed !== 1) {
            return null;
        }

        return (int) self::select('SELECT user_id FROM password_resets WHERE token_hash = ?', [$hash])[0]['user_id'];
    }

    private static function count(string $where, array $params): int
    {
        return (int) self::select("SELECT COUNT(*) AS n FROM password_resets WHERE $where", $params)[0]['n'];
    }
}
