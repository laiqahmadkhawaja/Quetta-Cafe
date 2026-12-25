<?php
/**
 * Database Configuration & Auto-Migration Runner (Non-MVC PHP)
 * Automatically creates DB (if allowed) and runs pending migrations on the server.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'quetta_cafe');
define('DB_USER', 'root');
define('DB_PASS', '');

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Unknown database') !== false || $e->getCode() == 1049) {
            $rootPdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
            $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } else {
            die('Database Connection Error: ' . htmlspecialchars($e->getMessage()));
        }
    }

    runMigrations($pdo);
    return $pdo;
}

/**
 * Ensures the `migrations` table exists and auto-runs any pending .sql/.php migrations.
 */
function runMigrations(PDO $pdo): array {
    static $ranThisRequest = false;
    if ($ranThisRequest) {
        return [];
    }
    $ranThisRequest = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(150) NOT NULL UNIQUE,
            batch INT NOT NULL DEFAULT 1,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $applied = $pdo->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
    $appliedMap = array_flip($applied);

    $dir = __DIR__ . '/migrations';
    if (!is_dir($dir)) {
        return [];
    }

    $files = scandir($dir);
    natsort($files);

    $pending = [];
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $ext = pathinfo($f, PATHINFO_EXTENSION);
        if (!in_array($ext, ['sql', 'php'], true)) {
            continue;
        }
        if (!isset($appliedMap[$f])) {
            $pending[] = $f;
        }
    }

    if (empty($pending)) {
        return [];
    }

    $batch = (int)$pdo->query("SELECT COALESCE(MAX(batch), 0) FROM migrations")->fetchColumn() + 1;
    $stmtLog = $pdo->prepare("INSERT INTO migrations (migration, batch) VALUES (?, ?)");
    $executed = [];

    foreach ($pending as $file) {
        $fullPath = $dir . '/' . $file;
        $ext = pathinfo($file, PATHINFO_EXTENSION);

        if ($ext === 'sql') {
            $sql = file_get_contents($fullPath);
            if (trim($sql) !== '') {
                $pdo->exec($sql);
            }
        } elseif ($ext === 'php') {
            $fn = require $fullPath;
            if (is_callable($fn)) {
                $fn($pdo);
            }
        }

        $stmtLog->execute([$file, $batch]);
        $executed[] = $file;
    }

    return $executed;
}
