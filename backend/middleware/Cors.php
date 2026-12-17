<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;

/** Lets the React app, which runs on another port, call this API from the browser. */
final class Cors
{
    /** Returns true when the request was only a browser "preflight" check and is finished. */
    public static function handle(Request $request): bool
    {
        header('Access-Control-Allow-Origin: ' . Config::get('FRONTEND_ORIGIN', 'http://localhost:5173'));
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');

        if ($request->method !== 'OPTIONS') {
            return false;
        }

        header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
        http_response_code(204);

        return true;
    }
}
