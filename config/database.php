<?php
declare(strict_types=1);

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
    if ($driver === 'sqlite') {
        $path = env_str('DB_SQLITE_PATH', dirname(__DIR__) . '/data/app.sqlite');
        $dir = dirname($path);
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        $dsn = 'sqlite:' . $path;
        try {
            $pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Error de conexión SQLite: ' . $e->getMessage());
        }
        // Initialize schema if empty
        init_sqlite_schema($pdo);
        return $pdo;
    }

    // MySQL
    $host    = env_str('DB_HOST', '127.0.0.1');
    $port    = env_str('DB_PORT', '3306');
    $db      = env_str('DB_DATABASE', '');
    $user    = env_str('DB_USERNAME', 'root');
    $pass    = env_str('DB_PASSWORD', '');
    $charset = env_str('DB_CHARSET', 'utf8mb4');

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

function init_sqlite_schema(PDO $pdo): void {
    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS proveedores (
            id_proveedor INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre TEXT NOT NULL,
            contacto TEXT,
            vendedor TEXT,
            dia_pedido TEXT,
            credito INTEGER DEFAULT 0,
            categoria TEXT,
            observaciones TEXT
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS pedidos (
            id_pedido INTEGER PRIMARY KEY AUTOINCREMENT,
            fecha TEXT NOT NULL,
            id_proveedor INTEGER NOT NULL,
            estado TEXT DEFAULT "pendiente",
            observaciones TEXT
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS productos (
            id_producto INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre TEXT NOT NULL,
            unidad TEXT,
            categoria TEXT,
            normalized_name TEXT
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS pedido_items (
            id_item INTEGER PRIMARY KEY AUTOINCREMENT,
            id_pedido INTEGER NOT NULL,
            id_producto INTEGER NOT NULL,
            cantidad REAL NOT NULL,
            precio_unitario REAL
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS proveedor_productos (
            id_proveedor INTEGER NOT NULL,
            id_producto INTEGER NOT NULL,
            precio_unitario REAL,
            PRIMARY KEY (id_proveedor, id_producto)
        )');
    } catch (Throwable $e) {
        // swallow errors; schema may already exist
    }
}
