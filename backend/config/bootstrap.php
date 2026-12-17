<?php

declare(strict_types=1);

// Shared start-up for the API and the command-line scripts.

// Loads a class file the first time the class is used, e.g.
// App\Models\Ward -> backend/models/Ward.php
spl_autoload_register(function (string $class): void {
    $folders = [
        'App\\Controllers\\' => 'controllers',
        'App\\Core\\'        => 'core',
        'App\\Middleware\\'  => 'middleware',
        'App\\Models\\'      => 'models',
    ];

    foreach ($folders as $prefix => $folder) {
        if (str_starts_with($class, $prefix)) {
            $file = dirname(__DIR__) . "/$folder/" . substr($class, strlen($prefix)) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

App\Core\Config::load(dirname(__DIR__) . '/.env', __DIR__ . '/app.php');
