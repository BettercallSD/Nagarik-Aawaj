<?php

declare(strict_types=1);

namespace App\Core;

use JsonException;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        private readonly string $rawBody = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

        // Under Apache the project may sit in a subfolder; routes start at /api.
        $start = strpos($path, '/api/');
        if ($start !== false) {
            $path = substr($path, $start);
        }

        return new self(
            $_SERVER['REQUEST_METHOD'],
            rtrim($path, '/') ?: '/',
            $_GET,
            file_get_contents('php://input') ?: ''
        );
    }

    /** The JSON body as an array. */
    public function json(): array
    {
        try {
            $data = json_decode($this->rawBody, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (!is_array($data)) {
            throw new HttpException(400, 'invalid_json', 'The request body must be a JSON object.');
        }

        return $data;
    }
}
