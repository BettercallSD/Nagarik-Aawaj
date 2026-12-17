<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/** Throw this anywhere to stop and send the client a JSON error. */
final class HttpException extends RuntimeException
{
    /** @param array<string, string> $fields validation message for each invalid field */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
