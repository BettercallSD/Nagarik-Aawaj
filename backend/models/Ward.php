<?php

declare(strict_types=1);

namespace App\Models;

final class Ward extends Model
{
    /** The list leaves out boundaries, which can be large. */
    public static function all(): array
    {
        return self::select('SELECT id, ward_number, name FROM wards ORDER BY ward_number');
    }

    public static function find(int $id): ?array
    {
        $ward = self::select('SELECT id, ward_number, name, boundary FROM wards WHERE id = ?', [$id])[0] ?? null;

        // MySQL returns JSON columns as text; decode it so the API sends real GeoJSON.
        if ($ward !== null && $ward['boundary'] !== null) {
            $ward['boundary'] = json_decode($ward['boundary'], true, 512, JSON_THROW_ON_ERROR);
        }

        return $ward;
    }
}
