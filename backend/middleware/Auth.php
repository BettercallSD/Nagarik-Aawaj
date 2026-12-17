<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\HttpException;
use App\Models\User;

/** Remembers who is logged in, using a PHP session and a secure cookie. */
final class Auth
{
    private const IDLE_SECONDS = 7200; // log out after 2 hours without activity

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('nagarik_session');
        session_start([
            'use_strict_mode' => true,      // refuse session ids the server did not create
            'cookie_httponly' => true,      // JavaScript cannot read the cookie
            'cookie_samesite' => 'Lax',     // other websites cannot send it with their requests
            'cookie_secure'   => Config::get('SESSION_SECURE', 'true') !== 'false', // HTTPS only
            'gc_maxlifetime'  => self::IDLE_SECONDS,
        ]);

        if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > self::IDLE_SECONDS) {
            $_SESSION = [];
        }
        $_SESSION['last_seen'] = time();
    }

    public static function login(int $userId): void
    {
        self::startSession();
        // A new id at login makes any id an attacker planted earlier useless.
        session_regenerate_id(true);
        $_SESSION = [
            'user_id'         => $userId,
            'session_version' => User::sessionVersion($userId),
            'last_seen'       => time(),
        ];
    }

    public static function logout(): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION = [];
    }

    /**
     * The logged-in user, or null. It is read from the database on every request,
     * so a deactivated account, a changed ward or a changed password takes effect
     * immediately.
     */
    public static function user(): ?array
    {
        self::startSession();
        $user = isset($_SESSION['user_id'], $_SESSION['session_version'])
            ? User::findForSession($_SESSION['user_id'], $_SESSION['session_version'])
            : null;

        return $user !== null && $user['is_active'] ? $user : null;
    }

    /** @param string[] $roles roles that may continue */
    public static function requireRole(array $roles): array
    {
        $user = self::user()
            ?? throw new HttpException(401, 'login_required', 'Please log in first.');

        if (!in_array($user['role'], $roles, true)) {
            throw new HttpException(403, 'forbidden', 'Your account may not do this.');
        }

        return $user;
    }
}
