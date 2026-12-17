<?php

declare(strict_types=1);

// Creates the database and runs each new file in database/migrations, in order.
//   php backend/bin/migrate.php          create or update the tables
//   php backend/bin/migrate.php --seed   also add the sample data

use App\Core\Config;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require dirname(__DIR__) . '/config/bootstrap.php';

function runFile(PDO $pdo, string $file): void
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));

    // One statement at a time, so an error points at the statement that failed.
    foreach (preg_split('/;\s*(?:\R|$)/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

$name = Config::get('DB_NAME', 'nagarik_awaaz');
if (!preg_match('/^\w+$/D', $name)) {
    exit("DB_NAME may only contain letters, numbers and underscores.\n");
}

$current = 'connecting to MySQL';
try {
    $pdo = Database::connect(null);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$name`");
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        filename VARCHAR(190) NOT NULL PRIMARY KEY,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB');

    $folders = ['migrations'];
    if (in_array('--seed', $argv, true)) {
        $folders[] = 'seeds';
    }

    $applied = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($folders as $folder) {
        foreach (glob(dirname(__DIR__, 2) . "/database/$folder/*.sql") as $file) {
            $current = $folder . '/' . basename($file);
            if (in_array($current, $applied, true)) {
                continue;
            }
            runFile($pdo, $file);
            $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (?)')->execute([$current]);
            echo "Applied $current\n";
        }
    }
    echo "Database '$name' is up to date.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Failed at $current: {$e->getMessage()}\n");
    exit(1);
}
