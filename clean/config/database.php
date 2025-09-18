<?php
declare(strict_types=1);

// Versión autocontenida para "clean/". Usa SQLite por defecto y crea esquema + semillas mínimas.

function loadEnvIfPresentClean(): void {
    $baseDir = dirname(__DIR__);
    // En clean/, baseDir es clean/. Necesitamos BASE_DIR para paths relativos (data/app.sqlite)
    $envPath = $baseDir . '/.env';
    if (!file_exists($envPath)) return;
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $t = trim($line);
        if ($t === '' || $t[0] === '#') continue;
        [$k,$v] = array_map('trim', array_pad(explode('=', $line, 2), 2, ''));
        if ($k === '') continue;
        $v = trim($v, " \t\n\r\0\x0B\"'" );
        $_ENV[$k] = $v; putenv("$k=$v");
    }
    // Resolver BASE_DIR si existe placeholder
    $pwd = getcwd(); if ($pwd) { $_ENV['PWD'] = $pwd; putenv('PWD='.$pwd); }
    if (!empty($_ENV['DB_SQLITE_PATH'])) {
        $path = $_ENV['DB_SQLITE_PATH'];
        // Reemplazar ${BASE_DIR} y ${PWD}
        $path = str_replace(['${BASE_DIR}','${PWD}'], [dirname(__DIR__), $pwd ?: dirname(__DIR__)], $path);
        $_ENV['DB_SQLITE_PATH'] = $path; putenv('DB_SQLITE_PATH='.$path);
    }
}

loadEnvIfPresentClean();

function envc(string $key, ?string $default = null): ?string {
    $v = getenv($key);
    if ($v !== false) return $v;
    return array_key_exists($key, $_ENV) ? $_ENV[$key] : $default;
}

function db_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $driver  = envc('DB_DRIVER', 'sqlite');
    if ($driver === 'sqlite') {
        $path = envc('DB_SQLITE_PATH', dirname(__DIR__) . '/data/app.sqlite');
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
        init_sqlite_schema_and_seed($pdo);
        return $pdo;
    }

    // MySQL (opcional)
    $host    = envc('DB_HOST', '127.0.0.1');
    $port    = envc('DB_PORT', '3306');
    $db      = envc('DB_DATABASE', '');
    $user    = envc('DB_USERNAME', 'root');
    $pass    = envc('DB_PASSWORD', '');
    $charset = envc('DB_CHARSET', 'utf8mb4');

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    try { $pdo = new PDO($dsn, $user, $pass, $options); } catch (PDOException $e) {
        throw new RuntimeException('Error de conexión DB: ' . $e->getMessage());
    }
    return $pdo;
}

function init_sqlite_schema_and_seed(PDO $pdo): void {
    // Tablas (SQLite; tipos adaptados)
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

    $pdo->exec('CREATE TABLE IF NOT EXISTS compras (
        id_compra INTEGER PRIMARY KEY AUTOINCREMENT,
        id_proveedor INTEGER NOT NULL,
        fecha TEXT NOT NULL,
        monto_total REAL,
        medio_pago TEXT,
        observaciones TEXT
    )');

    try { $pdo->exec('CREATE INDEX IF NOT EXISTS idx_productos_normalized ON productos (normalized_name)'); } catch (Throwable $e) {}

    // Semilla mínima si no hay proveedores
    $count = (int)($pdo->query('SELECT COUNT(*) FROM proveedores')->fetchColumn() ?: 0);
    if ($count === 0) {
        $pdo->beginTransaction();
        try {
            $pdo->exec("INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones) VALUES
                ('HIPER LIMPIO', 'geraldine@hiperlimpio.com', 'Geraldine', 'Lunes', 1, 'Limpieza y Envases', 'Proveedor de productos de limpieza y envases kraft'),
                ('COLUN', 'nacha@colun.cl', 'Nacha', 'Martes', 1, 'Lácteos', 'Proveedor de productos lácteos y derivados'),
                ('ORDENES', 'eduardo@ordenes.cl', 'Eduardo', 'Miércoles', 1, 'Ingredientes', 'Proveedor de ingredientes para panadería y repostería')");
            // Un puñado de productos de ejemplo
            $products = [
                'Bidón de cloro','Bolsas de papel grande y mediana','Caja kraft 3500 ml','Cuchara madera','Lavaloza Bidón',
                'Leche entera','Mantequilla 250gr','Queso ranco laminado 5kg',
                'Azucar 5 kg lansa','Harina 25 kg collico todo uso genero','Leche condensada nestle 397 gr'
            ];
            $insP = $pdo->prepare('INSERT INTO productos (nombre, unidad, categoria, normalized_name) VALUES (?, ?, ?, ?)');
            foreach ($products as $n) {
                $unit = 'unidades'; $cat = 'General'; $norm = normalize_name($n);
                $insP->execute([$n, $unit, $cat, $norm]);
            }
            // Asociar algunos a HIPER LIMPIO (id 1) con precios
            $ids = $pdo->query('SELECT id_producto FROM productos')->fetchAll(PDO::FETCH_COLUMN);
            $insPP = $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto, precio_unitario) VALUES (?,?,?)');
            $price = 1000;
            foreach ($ids as $pid) { $insPP->execute([1, (int)$pid, $price]); $price += 200; }
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); }
    }
}

function normalize_name(string $s): string {
    $x = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
    $x = strtolower($x ?: '');
    $x = preg_replace('/[^a-z0-9]+/','', $x);
    return $x ?: '';
}
