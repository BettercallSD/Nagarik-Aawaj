<?php

declare(strict_types=1);

/*
 * Every setting of the API, in one place.
 *
 * Values that differ between computers (passwords, addresses, debug mode) come
 * from backend/.env, or from the server's environment variables on a real
 * server. The second argument of each env call is the value used when .env
 * leaves it out. Everything else is fixed here for every computer.
 *
 * Read a setting with Config::get('database.host').
 */

use App\Core\Config;

return [
    'app' => [
        'name'  => 'Nagarik Aawaj',
        // Show error details in API answers. Only on your own PC, never on the server.
        'debug' => Config::envBool('APP_DEBUG', false),
        // The React site's address: allowed by CORS, and used in links in emails.
        'frontend_origin' => rtrim(Config::env('FRONTEND_ORIGIN', 'http://localhost:5173'), '/'),
    ],

    'database' => [
        'host'     => Config::env('DB_HOST', '127.0.0.1'),
        'port'     => Config::envInt('DB_PORT', 3306),
        'name'     => Config::env('DB_NAME', 'nagarik_awaaz'),
        'user'     => Config::env('DB_USER', 'root'),
        'password' => Config::env('DB_PASSWORD', ''),
    ],

    'session' => [
        // Send the login cookie over HTTPS only. Turn off only on your own PC.
        'secure'       => Config::envBool('SESSION_SECURE', true),
        // Log out after this long without any request.
        'idle_seconds' => 2 * 60 * 60,
    ],

    'login_limits' => [
        // Wrong passwords (at login or password change) before an account is locked.
        'max_per_account' => 5,
        // Wrong passwords from one network address. Higher, because a whole campus can share one.
        'max_per_ip'      => 50,
        // How long the lock lasts, and how far back wrong passwords are counted.
        'window_minutes'  => 15,
    ],

    'password_reset' => [
        // How long an emailed reset link works.
        'link_valid_minutes' => 30,
        // Reset emails per account in 15 minutes, and per network address in an hour.
        'max_per_account'    => 3,
        'max_per_ip'         => 20,
    ],

    'mail' => [
        // "log" writes each email to backend/storage/mail.log instead of sending it.
        'driver' => Config::env('MAIL_DRIVER', 'log'),
        'from'   => Config::env('MAIL_FROM', 'no-reply@nagarik-aawaj.local'),
    ],
];
