<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpException;
use PDOException;

final class User extends Model
{
    // password_hash is left out on purpose, so it can never reach a response.
    private const COLUMNS = 'id, full_name, email, phone, role, ward_id, department_id, is_active';

    private const DUPLICATE_ENTRY = 1062; // MySQL's error number for a broken UNIQUE rule

    public static function find(int $id): ?array
    {
        $rows = self::select('SELECT ' . self::COLUMNS . ' FROM users WHERE id = ?', [$id]);

        return $rows === [] ? null : self::format($rows[0]);
    }

    public static function allStaff(): array
    {
        $rows = self::select('SELECT ' . self::COLUMNS . " FROM users WHERE role = 'staff' ORDER BY full_name, id");

        return array_map(self::format(...), $rows);
    }

    /**
     * The user for a login session, or null if the password changed since the
     * session started (its session_version is then out of date).
     */
    public static function findForSession(int $id, int $sessionVersion): ?array
    {
        $rows = self::select(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE id = ? AND session_version = ?',
            [$id, $sessionVersion]
        );

        return $rows === [] ? null : self::format($rows[0]);
    }

    /** Only for checking a password at login. */
    public static function findLogin(string $email): ?array
    {
        return self::select(
            'SELECT id, email, password_hash, is_active, session_version FROM users WHERE email = ?',
            [$email]
        )[0] ?? null;
    }

    /** Only for checking a password before changing it. */
    public static function findLoginById(int $id): ?array
    {
        return self::select(
            'SELECT id, email, password_hash, is_active, session_version FROM users WHERE id = ?',
            [$id]
        )[0] ?? null;
    }

    public static function findActiveByEmail(string $email): ?array
    {
        $rows = self::select('SELECT ' . self::COLUMNS . ' FROM users WHERE email = ? AND is_active = 1', [$email]);

        return $rows === [] ? null : self::format($rows[0]);
    }

    public static function sessionVersion(int $id): int
    {
        return (int) (self::select('SELECT session_version FROM users WHERE id = ?', [$id])[0]['session_version'] ?? 0);
    }

    public static function create(
        string $fullName,
        string $email,
        ?string $phone,
        string $password,
        string $role,
        ?int $wardId = null,
        ?int $departmentId = null,
    ): array {
        try {
            self::run(
                'INSERT INTO users (full_name, email, phone, password_hash, role, ward_id, department_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $wardId, $departmentId]
            );
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === self::DUPLICATE_ENTRY) {
                throw new HttpException(409, 'email_taken', 'This email already has an account.', [
                    'email' => 'This email already has an account.',
                ]);
            }
            throw $e;
        }

        return self::find((int) Database::connection()->lastInsertId());
    }

    public static function updateStaff(int $id, int $wardId, ?int $departmentId, bool $isActive): void
    {
        self::run(
            "UPDATE users SET ward_id = ?, department_id = ?, is_active = ? WHERE id = ? AND role = 'staff'",
            [$wardId, $departmentId, (int) $isActive, $id]
        );
    }

    /** Only for upgrading the hash format at login. Other logins keep working. */
    public static function rehashPassword(int $id, string $password): void
    {
        self::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    /** A real password change: every existing login of this account is ended. */
    public static function changePassword(int $id, string $password): void
    {
        self::run(
            'UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $id]
        );
    }

    private static function format(array $user): array
    {
        $user['is_active'] = (bool) $user['is_active'];

        return $user;
    }
}
