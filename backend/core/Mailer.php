<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Sends email. For now there is one way to send, MAIL_DRIVER=log, which writes
 * each email to backend/storage/mail.log instead of sending it, so the reset
 * flow can be tested without a mail server. A real sender is added before launch.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        $driver = Config::get('MAIL_DRIVER', 'log');
        if ($driver !== 'log') {
            throw new RuntimeException("MAIL_DRIVER '$driver' is not supported yet. Use log.");
        }

        $folder = dirname(__DIR__) . '/storage';
        if (!is_dir($folder) && !mkdir($folder, 0770, true) && !is_dir($folder)) {
            throw new RuntimeException("Cannot create $folder");
        }

        $from = Config::get('MAIL_FROM', 'no-reply@nagarik-aawaj.local');
        $message = sprintf(
            "----- %s -----\nFrom: %s\nTo: %s\nSubject: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $from,
            $to,
            $subject,
            $body
        );
        file_put_contents("$folder/mail.log", $message, FILE_APPEND | LOCK_EX);
    }
}
