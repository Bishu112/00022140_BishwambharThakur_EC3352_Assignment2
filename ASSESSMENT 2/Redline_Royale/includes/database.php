<?php
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Copy config.example.php to config.php and enter the local MySQL settings.');
}
$config = require $configFile;

$pdo = null;
$dbProblem = '';
$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
$ports = !empty($config['port']) ? [(int)$config['port']] : [3306, 3307];
if (!empty($config['port'])) {
    foreach ([3306, 3307] as $alt) {
        if (!in_array($alt, $ports, true)) $ports[] = $alt;
    }
}
$charset = $config['charset'] ?? 'utf8mb4';

foreach ($ports as $port) {
    try {
        $server = new PDO("mysql:host={$config['host']};port={$port};charset={$charset}", $config['username'], $config['password'] ?? '', $opts);
    } catch (PDOException $e) {
        $dbProblem = $e->getMessage();
        continue;
    }
    try {
        $exists = $server->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=" . $server->quote($config['database']))->fetchColumn();
        if (!$exists) {
            $sqlFile = APP_ROOT . '/database/redline_royale.sql';
            if (!is_file($sqlFile)) {
                throw new PDOException('The database export file is missing.');
            }
            $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($sqlFile));
            foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
                $statement = trim($statement);
                if ($statement !== '') $server->exec($statement);
            }
        } else {
            $has = $server->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=" . $server->quote($config['database']) . " AND TABLE_NAME IN ('users','vendor_profiles','categories','products','orders','order_items','transactions','order_status_history','reviews','product_views')")->fetchColumn();
            if ((int)$has !== 10) {
                $dbProblem = 'The configured database exists but is missing application tables. Import database/redline_royale.sql into a fresh database or restore the missing tables.';
                break;
            }
        }
        $pdo = new PDO("mysql:host={$config['host']};port={$port};dbname={$config['database']};charset={$charset}", $config['username'], $config['password'] ?? '', $opts);
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
        break;
    } catch (PDOException $e) {
        $dbProblem = $e->getMessage();
        $pdo = null;
    }
}

if ($pdo === null) {
    $_SESSION['db_error'] = 'Database unavailable. Start MySQL/MariaDB, check the PDO MySQL extension and settings, and confirm the configured database has all ten tables.';
    error_log('Redline Royale DB error: ' . $dbProblem);
}

if ($pdo !== null) {
    try {
        $hasImages = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='product_images'")->fetchColumn();
        if ((int)$hasImages === 0) {
            $migrationFile = APP_ROOT . '/database/migration_add_product_images.sql';
            if (is_file($migrationFile)) {
                $migrationSql = preg_replace('/^\s*--.*$/m', '', file_get_contents($migrationFile));
                foreach (preg_split('/;\s*(?:\r?\n|$)/', $migrationSql) as $statement) {
                    $statement = trim($statement);
                    if ($statement !== '') $pdo->exec($statement);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Product image migration skipped: ' . $e->getMessage());
    }
}

if ($pdo !== null) {
    try {
        $has = static function (string $table, string $column): bool {
            global $pdo;
            return (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . $pdo->quote($table) . " AND COLUMN_NAME=" . $pdo->quote($column))->fetchColumn() > 0;
        };
        if (!$has('users', 'status')) $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active'");
        if (!$has('vendor_profiles', 'status')) $pdo->exec("ALTER TABLE vendor_profiles ADD COLUMN status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active'");
        $hasContact = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contact_messages'")->fetchColumn();
        if ((int)$hasContact === 0) {
            $pdo->exec("CREATE TABLE contact_messages (message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, subject VARCHAR(180) NOT NULL, message TEXT NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
        }
        $hasReset = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='password_resets'")->fetchColumn();
        if ((int)$hasReset === 0) {
            $pdo->exec("CREATE TABLE password_resets (reset_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_password_resets_email (email), INDEX idx_password_resets_token (token_hash)) ENGINE=InnoDB");
        }
    } catch (Throwable $e) {
        error_log('Master schema migration skipped: ' . $e->getMessage());
    }
}
