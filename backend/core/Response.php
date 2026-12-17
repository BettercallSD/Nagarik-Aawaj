<?php

declare(strict_types=1);

namespace App\Core;

/** Every response has the same shape, so React and Java can handle them all alike. */
final class Response
{
    public static function success(mixed $data, int $status = 200): void
    {
        self::send($status, ['success' => true, 'data' => $data]);
    }

    public static function error(HttpException $e): void
    {
        $error = ['code' => $e->errorCode, 'message' => $e->getMessage()];
        if ($e->fields !== []) {
            $error['fields'] = $e->fields;
        }

        self::send($e->status, ['success' => false, 'error' => $error]);
    }

    private static function send(int $status, array $body): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
