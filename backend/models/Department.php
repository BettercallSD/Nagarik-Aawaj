<?php

declare(strict_types=1);

namespace App\Models;

final class Department extends Model
{
    public static function all(): array
    {
        return self::select('SELECT id, name FROM departments ORDER BY name');
    }

    public static function find(int $id): ?array
    {
        return self::select('SELECT id, name FROM departments WHERE id = ?', [$id])[0] ?? null;
    }
}
