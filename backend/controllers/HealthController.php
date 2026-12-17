<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class HealthController
{
    /** Proves that PHP is running and can query MySQL. */
    public function show(Request $request): void
    {
        Database::connection()->query('SELECT 1');

        Response::success(['api' => 'running', 'database' => 'connected']);
    }
}
