<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Loads the settings in config/app.php. Passwords and other values that differ
 * between computers are read from .env, so they stay out of the code and out of Git.
 */
final class Config
{
    private static array $env = [];
    private static array $settings = [];

    public static function load(string $envFile, string $settingsFile): void
    {
        self::$env = is_file($envFile) ? self::parseEnv($envFile) : [];
        self::$settings = require $settingsFile;
    }

    /**
     * One setting, by group and name: Config::get('database.host').
     * A name that does not exist is an error, so a typo is found at once.
     */
    public static function get(string $key): mixed
    {
        $value = self::$settings;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                throw new RuntimeException("Unknown setting '$key'. Settings are listed in config/app.php.");
            }
            $value = $value[$part];
        }

        return $value;
    }

    public static function isDebug(): bool
    {
        return self::get('app.debug');
    }

    /** For config/app.php. A real environment variable (used on a server) wins over .env. */
    public static function env(string $key, string $default): string
    {
        $fromEnvironment = getenv($key);

        return $fromEnvironment !== false ? $fromEnvironment : (self::$env[$key] ?? $default);
    }

    public static function envBool(string $key, bool $default): bool
    {
        $value = strtolower(self::env($key, $default ? 'true' : 'false'));
        if (!in_array($value, ['true', 'false'], true)) {
            throw new RuntimeException("$key in .env must be true or false.");
        }

        return $value === 'true';
    }

    public static function envInt(string $key, int $default): int
    {
        $value = filter_var(self::env($key, (string) $default), FILTER_VALIDATE_INT);
        if ($value === false) {
            throw new RuntimeException("$key in .env must be a whole number.");
        }

        return $value;
    }

    private static function parseEnv(string $file): array
    {
        $values = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $values[trim($key)] = trim($value);
        }

        return $values;
    }
}
