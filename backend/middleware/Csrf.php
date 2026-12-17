<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;

/**
 * Stops other websites from submitting requests as a logged-in user. The browser
 * attaches our cookie by itself, but only our own pages can read this token.
 */
final class Csrf
{
    public static function token(): string
    {
        Auth::startSession();

        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function check(): void
    {
        if (!hash_equals(self::token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            throw new HttpException(403, 'invalid_csrf_token', 'Your session has changed. Please reload and try again.');
        }
    }
}
