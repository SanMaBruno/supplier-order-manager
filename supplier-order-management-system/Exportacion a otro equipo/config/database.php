<?php
declare(strict_types=1);

use PDO; use PDOException; use Throwable;

// Carga .env (via vlucas/phpdotenv si existe) o .env plano como fallback
function loadEnvIfPresent(): void {
    $baseDir = dirname(__DIR__);
    $autoload = $baseDir . '/vendor/autoload.php';
    if (file_exists($autoload)) {
        @require_once $autoload;
        if (class_exists(\Dotenv\Dotenv::class)) {
            try { \Dotenv\Dotenv::createImmutable($baseDir)->load(); } catch (Throwable $e) {}
            return;
        }
    }
    $envPath = $baseDir . '/.env';
    if (!file_exists($envPath)) return;
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $t = trim($line);
        if ($t === '' || $t[0] === '#') continue;
        [$k,$v] = array_map('trim', array_pad(explode('=', $line, 2), 2, ''));
        if ($k === '') continue;
        $v = trim($v, " \t\n\r\0\x0B\"'");
        $_ENV[$k] = $v; putenv("$k=$v");
    }
}

loadEnvIfPresent();

function env_str(string $key, ?string $default = null): ?string {
    $v = getenv($key);
    if ($v !== false) return $v;
    return array_key_exists($key, $_ENV) ? $_ENV[$key] : $default;
}

function db_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $driver  = env_str('DB_DRIVER', 'mysql');
    $host    = env_str('DB_HOST', '127.0.0.1');
    $port    = env_str('DB_PORT', '3306');
    $db      = env_str('DB_DATABASE', '');
    $user    = env_str('DB_USERNAME', 'root');
    $pass    = env_str('DB_PASSWORD', '');
    $charset = env_str('DB_CHARSET', 'utf8mb4');

    if ($driver !== 'mysql') {
        throw new RuntimeException('Sólo se soporta MySQL por ahora.');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        throw new RuntimeException('Error de conexión DB: ' . $e->getMessage());
    }
    return $pdo;
}
