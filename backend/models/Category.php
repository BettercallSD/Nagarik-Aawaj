<?php

declare(strict_types=1);

namespace App\Models;

final class Category extends Model
{
    public static function all(?int $departmentId = null): array
    {
        $sql = 'SELECT c.id, c.name, c.department_id, d.name AS department_name
                FROM complaint_categories c
                JOIN departments d ON d.id = c.department_id';
        $params = [];

        if ($departmentId !== null) {
            $sql .= ' WHERE c.department_id = ?';
            $params[] = $departmentId;
        }

        return self::select($sql . ' ORDER BY c.id', $params);
    }
}
