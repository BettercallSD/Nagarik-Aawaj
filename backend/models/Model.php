<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOStatement;

/** Shared query helpers. Values always go in $params, never inside the SQL text. */
abstract class Model
{
    protected static function select(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    protected static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
