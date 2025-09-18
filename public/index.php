<?php
@require_once __DIR__ . '/../vendor/autoload.php';
if (class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
    try { $dotenv->load(); } catch (Throwable $e) {}
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Repositories/ProveedorRepository.php';
require_once __DIR__ . '/../src/Repositories/PedidoRepository.php';
require_once __DIR__ . '/../src/Repositories/ProductoRepository.php';
require_once __DIR__ . '/../src/Controllers/ProviderController.php';
require_once __DIR__ . '/../src/Controllers/OrderController.php';
require_once __DIR__ . '/../src/Controllers/ProductoController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

function dbAvailable(): bool { try { db_pdo(); return true; } catch (Throwable $e) { return false; } }

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

switch ($path) {
    case '/':
        echo json_encode([
            'message' => 'Supplier & Orders API',
            'version' => '1.0.0',
            'endpoints' => [
                'GET /providers' => 'Listar proveedores',
                'GET /products' => 'Listar productos',
                'GET /orders' => 'Listar órdenes de compra',
                'GET /orders?provider_id={id}' => 'Listar órdenes por proveedor',
                'POST /orders' => 'Crear una nueva orden (mock)'
            ],
            'status' => 'active'
        ]);
        break;

    case '/providers':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        $controller = new App\Controllers\ProviderController(App\Repositories\ProveedorRepository::fromDefaultConnection());
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            if (isset($_GET['id'])) { $controller->show((int)$_GET['id']); }
            else { $controller->index(); }
        } elseif ($method === 'POST') {
            $controller->store();
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->update((int)$_GET['id']);
        } elseif ($method === 'DELETE') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->destroy((int)$_GET['id']);
        } else { http_response_code(405); echo json_encode(['error' => 'Method Not Allowed']); }
        break;

    case '/products':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        $controller = new App\Controllers\ProductoController(App\Repositories\ProductoRepository::fromDefaultConnection());
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            if (isset($_GET['id'])) { $controller->show((int)$_GET['id']); }
            else { $controller->index(); }
        } elseif ($method === 'POST') {
            $controller->store();
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->update((int)$_GET['id']);
        } elseif ($method === 'DELETE') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->destroy((int)$_GET['id']);
        } else { http_response_code(405); echo json_encode(['error' => 'Method Not Allowed']); }
        break;

    case '/proveedores-con-productos':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        try {
            $pdo = db_pdo();
            $sql = "SELECT 
                        p.id_proveedor, p.nombre as proveedor_nombre, p.vendedor,
                        prod.id_producto, prod.nombre as producto_nombre, prod.unidad, prod.categoria
                    FROM proveedores p
                    LEFT JOIN proveedor_productos pp ON p.id_proveedor = pp.id_proveedor
                    LEFT JOIN productos prod ON pp.id_producto = prod.id_producto
                    ORDER BY p.id_proveedor, prod.nombre";
            $stmt = $pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $resultado = [];
            foreach ($rows as $row) {
                $proveedorNombre = $row['proveedor_nombre'];
                if (!isset($resultado[$proveedorNombre])) {
                    $resultado[$proveedorNombre] = [
                        'id' => $row['id_proveedor'],
                        'nombre' => $proveedorNombre,
                        'encargado' => $row['vendedor'],
                        'productos' => []
                    ];
                }
                if ($row['id_producto']) {
                    $resultado[$proveedorNombre]['productos'][] = [
                        'id' => $row['id_producto'],
                        'nombre' => $row['producto_nombre'],
                        'unidad' => $row['unidad'],
                        'categoria' => $row['categoria'],
                        'cantidad' => 0
                    ];
                }
            }
            echo json_encode(array_values($resultado));
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    // --- Endpoints rápidos para UI simple (sin depender de controladores ausentes) ---
    case '/quick/provider':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        $pdo = db_pdo();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST') {
            $in = readJsonBody();
            $nombre = trim($in['nombre'] ?? ($_POST['nombre'] ?? ''));
            $vendedor = trim($in['vendedor'] ?? ($_POST['vendedor'] ?? ''));
            if ($nombre === '') { http_response_code(400); echo json_encode(['error' => 'nombre requerido']); break; }
            // intentar encontrar
            $stmt = $pdo->prepare('SELECT id_proveedor, nombre, vendedor FROM proveedores WHERE nombre = ? LIMIT 1');
            $stmt->execute([$nombre]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) { echo json_encode(['created' => false, 'proveedor' => $row]); break; }
            $stmt = $pdo->prepare('INSERT INTO proveedores (nombre, vendedor) VALUES (?, ?)');
            $stmt->execute([$nombre, $vendedor ?: null]);
            $id = (int)$pdo->lastInsertId();
            echo json_encode(['created' => true, 'proveedor' => ['id_proveedor' => $id, 'nombre' => $nombre, 'vendedor' => $vendedor]]);
        } else { http_response_code(405); echo json_encode(['error' => 'Method Not Allowed']); }
        break;

    case '/quick/provider-products':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        try {
            $pdo = db_pdo();
            // ensure relation table exists for current driver
            try {
                $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver === 'mysql') {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
                        id_proveedor INT NOT NULL,
                        id_producto INT NOT NULL,
                        PRIMARY KEY (id_proveedor, id_producto)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
                } else {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
                        id_proveedor INTEGER NOT NULL,
                        id_producto INTEGER NOT NULL,
                        PRIMARY KEY (id_proveedor, id_producto)
                    )");
                }
            } catch (Throwable $e) { /* ignore */ }
            $in = readJsonBody();
            $proveedorId = (int)($in['proveedor_id'] ?? 0);
            $proveedorNombre = trim($in['proveedor_nombre'] ?? '');
            $productos = $in['productos'] ?? [];
            if ($proveedorId <= 0 && $proveedorNombre === '') { http_response_code(400); echo json_encode(['error' => 'proveedor_id o proveedor_nombre requerido']); break; }
            if (!is_array($productos) || count($productos) === 0) { http_response_code(400); echo json_encode(['error' => 'productos requerido']); break; }

            // asegurar proveedor
            if ($proveedorId <= 0) {
                $stmt = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1');
                $stmt->execute([$proveedorNombre]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) $proveedorId = (int)$row['id_proveedor'];
                else {
                    $pdo->prepare('INSERT INTO proveedores (nombre) VALUES (?)')->execute([$proveedorNombre]);
                    $proveedorId = (int)$pdo->lastInsertId();
                }
            }
            $insertados = 0; $asociados = 0; $detalles = [];
            foreach ($productos as $p) {
                $nombre = trim(is_array($p) ? ($p['nombre'] ?? '') : (string)$p);
                if ($nombre === '') continue;
                // producto
                $stmt = $pdo->prepare('SELECT id_producto FROM productos WHERE nombre = ? LIMIT 1');
                $stmt->execute([$nombre]);
                $prod = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($prod) { $idProd = (int)$prod['id_producto']; }
                else {
                    $pdo->prepare('INSERT INTO productos (nombre) VALUES (?)')->execute([$nombre]);
                    $idProd = (int)$pdo->lastInsertId();
                    $insertados++;
                }
                // asociar
                $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)')->execute([$proveedorId, $idProd]);
                $asociados++;
                $detalles[] = ['id_producto' => $idProd, 'nombre' => $nombre];
            }
            echo json_encode(['ok' => true, 'proveedor_id' => $proveedorId, 'productos_insertados' => $insertados, 'asociaciones' => $asociados, 'detalles' => $detalles]);
        } catch (Throwable $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case '/quick/create-order':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        try {
            $pdo = db_pdo();
            $in = readJsonBody();
            $proveedorId = (int)($in['proveedor_id'] ?? 0);
            $proveedorNombre = trim($in['proveedor_nombre'] ?? '');
            $encargado = trim($in['encargado'] ?? '');
            $items = $in['items'] ?? [];
            if (($proveedorId <= 0 && $proveedorNombre === '') || !is_array($items) || count($items) === 0) {
                http_response_code(400); echo json_encode(['error' => 'proveedor y items requeridos']); break; }

            // asegurar proveedor
            if ($proveedorId <= 0) {
                $stmt = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1');
                $stmt->execute([$proveedorNombre]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) $proveedorId = (int)$row['id_proveedor'];
                else {
                    $pdo->prepare('INSERT INTO proveedores (nombre, vendedor) VALUES (?, ?)')->execute([$proveedorNombre, $encargado ?: null]);
                    $proveedorId = (int)$pdo->lastInsertId();
                }
            } else if ($encargado !== '') {
                $pdo->prepare('UPDATE proveedores SET vendedor=? WHERE id_proveedor=?')->execute([$encargado, $proveedorId]);
            }

            // crear pedido (fecha del lado de PHP para compatibilidad SQLite/MySQL)
            $today = date('Y-m-d');
            $stmtPedido = $pdo->prepare('INSERT INTO pedidos (fecha, id_proveedor, estado) VALUES (?, ?, ?)');
            $stmtPedido->execute([$today, $proveedorId, 'pendiente']);
            $pedidoId = (int)$pdo->lastInsertId();

            // asegurar tabla relacion proveedor_productos
            try {
                $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver === 'mysql') {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
                        id_proveedor INT NOT NULL,
                        id_producto INT NOT NULL,
                        PRIMARY KEY (id_proveedor, id_producto)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
                } else {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
                        id_proveedor INTEGER NOT NULL,
                        id_producto INTEGER NOT NULL,
                        PRIMARY KEY (id_proveedor, id_producto)
                    )");
                }
            } catch (Throwable $e) { /* ignore */ }

            $creados = 0; $itemsCre = 0;
            foreach ($items as $it) {
                $idProd = (int)($it['id_producto'] ?? 0);
                $nombre = trim($it['nombre'] ?? '');
                $cantidad = (float)($it['cantidad'] ?? 0);
                if ($cantidad <= 0) continue;
                if ($idProd <= 0 && $nombre === '') continue;
                if ($idProd <= 0) {
                    $stmt = $pdo->prepare('SELECT id_producto FROM productos WHERE nombre = ? LIMIT 1');
                    $stmt->execute([$nombre]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) $idProd = (int)$row['id_producto'];
                    else {
                        $pdo->prepare('INSERT INTO productos (nombre) VALUES (?)')->execute([$nombre]);
                        $idProd = (int)$pdo->lastInsertId();
                        $creados++;
                    }
                }
                // asociar proveedor-producto
                $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)')->execute([$proveedorId, $idProd]);
                // item
                $pdo->prepare('INSERT INTO pedido_items (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, NULL)')->execute([$pedidoId, $idProd, $cantidad]);
                $itemsCre++;
            }
            echo json_encode(['ok' => true, 'id_pedido' => $pedidoId, 'nuevos_productos' => $creados, 'items' => $itemsCre]);
        } catch (Throwable $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case '/orders':
        if (!dbAvailable()) { http_response_code(503); echo json_encode(['error' => 'DB no configurada']); break; }
        $controller = new App\Controllers\OrderController(App\Repositories\PedidoRepository::fromDefaultConnection());
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            if (isset($_GET['id'])) { $controller->show((int)$_GET['id']); }
            else { $controller->index(); }
        } elseif ($method === 'POST') {
            $controller->store();
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->update((int)$_GET['id']);
        } elseif ($method === 'DELETE') {
            if (!isset($_GET['id'])) { http_response_code(400); echo json_encode(['error' => 'id requerido']); break; }
            $controller->destroy((int)$_GET['id']);
        } else { http_response_code(405); echo json_encode(['error' => 'Method Not Allowed']); }
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'Not Found']);
}
