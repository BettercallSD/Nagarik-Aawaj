<?php

declare(strict_types=1);

// Every API request enters here. Only this folder should be visible to the web.

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\Cors;

// Errors go to the log, never into the JSON the client receives.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require dirname(__DIR__) . '/config/bootstrap.php';

// Turn PHP warnings into exceptions so they cannot be missed.
set_error_handler(function (int $level, string $message, string $file, int $line): bool {
    if ((error_reporting() & $level) === 0) {
        return false;
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

try {
    $request = Request::fromGlobals();
    if (!Cors::handle($request)) {
        $router = require dirname(__DIR__) . '/routes/api.php';
        $router->dispatch($request);
    }
} catch (HttpException $e) {
    Response::error($e);
} catch (Throwable $e) {
    error_log((string) $e);
    $message = Config::isDebug() ? $e->getMessage() : 'Something went wrong on the server.';
    Response::error(new HttpException(500, 'server_error', $message));
}
