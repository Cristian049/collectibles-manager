<?php

/**
 * Tiny migration runner — applies every .sql file in database/migrations/ in order.
 * No tracking table: all migrations use CREATE TABLE IF NOT EXISTS / guarded ALTERs,
 * so re-running is harmless.
 *
 *   php database/migrate.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

(Dotenv\Dotenv::createImmutable(__DIR__ . '/..'))->safeLoad();

$pdo   = Database::getInstance();
$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);

if (!$files) {
    echo "No migration files found.\n";
    exit;
}

foreach ($files as $file) {
    echo "Applying " . basename($file) . " ... ";
    $sql = file_get_contents($file);

    // strip full-line SQL comments and USE statements (the PDO connection already
    // selects the configured database via its DSN)
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $sql = preg_replace('/^\s*USE\s+[^;]+;/mi', '', $sql);

    $statements = array_filter(array_map('trim', explode(';', $sql)), fn ($s) => $s !== '');

    try {
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
        echo "ok\n";
    } catch (PDOException $e) {
        echo "FAILED\n  " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\nAll migrations applied.\n";
