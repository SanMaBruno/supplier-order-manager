<?php
// local-simple/index.php - single-file local app
require_once __DIR__ . '/../config/database.php';
$pdo = null;
try { $pdo = db_pdo(); } catch (Throwable $e) { die('<h3>DB error: '.htmlspecialchars($e->getMessage()).'</h3>'); }

// Ensure relation table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
    id_proveedor INT NOT NULL,
    id_producto INT NOT NULL,
    precio_unitario DECIMAL(10,2) NULL,
    PRIMARY KEY (id_proveedor, id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
// Add column if table existed without it
try { $pdo->exec("ALTER TABLE proveedor_productos ADD COLUMN precio_unitario DECIMAL(10,2) NULL"); } catch (Throwable $e) { /* ignore if exists */ }
// Ensure productos has a normalized name for dedup
try { $pdo->exec("ALTER TABLE productos ADD COLUMN normalized_name VARCHAR(120) NULL"); } catch (Throwable $e) { /* ignore if exists */ }
try { $pdo->exec("CREATE INDEX idx_productos_normalized ON productos (normalized_name)"); } catch (Throwable $e) { /* ignore if exists */ }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function post($k,$d=''){ return isset($_POST[$k])?trim((string)$_POST[$k]):$d; }
function req($k){ return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):''; }
function normalize_name(string $s): string {
    $x = iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
    $x = strtolower($x ?? '');
    // keep letters and numbers only
    $x = preg_replace('/[^a-z0-9]+/','', $x);
    return $x ?? '';
}

// CSV helpers to ensure clean output without HTML/warnings
function csv_begin(string $filename): void {
    // Prevent any buffered output before headers
    while (ob_get_level() > 0) { ob_end_clean(); }
    // Hide warnings/notices/HTML errors in CSV streams
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('html_errors', '0');
    }
    @error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
}
function csv_put($handle, array $row, string $del = ",", string $enc = '"', string $esc = "\\"): void {
    // Always pass all parameters to avoid deprecation warnings
    fputcsv($handle, $row, $del, $enc, $esc);
}

// Project label and filename-safe helper
$PROJECT_NAME = 'Local Simple - Proveedores y Pedidos';
function filename_from_label(string $label): string {
    $x = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label);
    $x = preg_replace('/[^A-Za-z0-9]+/', '_', $x ?? '');
    $x = trim($x, '_');
    return $x !== '' ? $x : 'Proyecto';
}

$msg = '';
$err = '';
$tab = req('tab') ?: 'pedidos';
$selectedProvId = (int)(req('prov_id') ?: 0);
$qmode = in_array(req('qmode'), ['day','week','month'], true) ? req('qmode') : 'day';
$flashHtml = '';
// Prefill map for quantities after adding a single product
$prefillQty = [];

// Flash message via query string (after redirects)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('msg') !== '') {
    $msg = req('msg');
}

// On-demand CSV export of all orders/items
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('export') === 'orders') {
    $base = filename_from_label($PROJECT_NAME);
    $today = date('Y-m-d');
    csv_begin($base . '_pedidos_todos_' . $today . '.csv');
    $out = fopen('php://output', 'w');
    // header row
    csv_put($out, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
    $sql = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor_nombre, v.vendedor,
                   i.id_producto, pr.nombre AS producto_nombre, i.cantidad
            FROM pedidos p
            JOIN proveedores v ON v.id_proveedor = p.id_proveedor
            JOIN pedido_items i ON i.id_pedido = p.id_pedido
            LEFT JOIN productos pr ON pr.id_producto = i.id_producto
            ORDER BY p.id_pedido, i.id_item";
    foreach ($pdo->query($sql, PDO::FETCH_ASSOC) as $row) {
        csv_put($out, [
            $row['id_pedido'], $row['fecha'], $row['id_proveedor'], $row['proveedor_nombre'], $row['vendedor'],
            $row['id_producto'], $row['producto_nombre'], $row['cantidad']
        ]);
    }
    fclose($out);
    exit;
}
// Export orders by a specific date
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('export') === 'orders_by_date') {
    $date = req('date');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date ?? '')) {
    $base = filename_from_label($PROJECT_NAME);
    csv_begin($base . '_pedidos_' . $date . '.csv');
        $out = fopen('php://output', 'w');
        csv_put($out, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
        $sql = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor_nombre, v.vendedor,
                       i.id_producto, pr.nombre AS producto_nombre, i.cantidad
                FROM pedidos p
                JOIN proveedores v ON v.id_proveedor = p.id_proveedor
                JOIN pedido_items i ON i.id_pedido = p.id_pedido
                LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                WHERE p.fecha = ?
                ORDER BY p.id_pedido, i.id_item";
        $st = $pdo->prepare($sql);
        $st->execute([$date]);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            csv_put($out, [
                $row['id_pedido'], $row['fecha'], $row['id_proveedor'], $row['proveedor_nombre'], $row['vendedor'],
                $row['id_producto'], $row['producto_nombre'], $row['cantidad']
            ]);
        }
        fclose($out);
        exit;
    }
}

// Export orders by range (week or month) as CSV (all providers)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('export') === 'orders_by_range') {
    $mode = req('mode');
    $ref = req('ref'); // YYYY-Www for week, YYYY-MM for month
    $base = filename_from_label($PROJECT_NAME);
    $start = null; $end = null; $label = '';
    if ($mode === 'week' && preg_match('/^(\d{4})-W(\d{2})$/', $ref ?? '', $m)) {
        $year = (int)$m[1]; $week = (int)$m[2];
        $start = date('Y-m-d', strtotime($year . 'W' . str_pad($week, 2, '0', STR_PAD_LEFT) . '1')); // Monday
        $end = date('Y-m-d', strtotime($year . 'W' . str_pad($week, 2, '0', STR_PAD_LEFT) . '7')); // Sunday
        $label = sprintf('%d-W%02d', $year, $week);
    } elseif ($mode === 'month' && preg_match('/^(\d{4})-(\d{2})$/', $ref ?? '', $m)) {
        $year = (int)$m[1]; $month = (int)$m[2];
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        $label = sprintf('%04d-%02d', $year, $month);
    }
    if ($start && $end) {
        csv_begin($base . '_pedidos_' . $label . '.csv');
        $out = fopen('php://output', 'w');
        csv_put($out, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
        $sql = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor_nombre, v.vendedor,
                       i.id_producto, pr.nombre AS producto_nombre, i.cantidad
                FROM pedidos p
                JOIN proveedores v ON v.id_proveedor = p.id_proveedor
                JOIN pedido_items i ON i.id_pedido = p.id_pedido
                LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                WHERE p.fecha BETWEEN ? AND ?
                ORDER BY p.fecha, p.id_pedido, i.id_item";
        $st = $pdo->prepare($sql); $st->execute([$start,$end]);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            csv_put($out, [
                $row['id_pedido'], $row['fecha'], $row['id_proveedor'], $row['proveedor_nombre'], $row['vendedor'],
                $row['id_producto'], $row['producto_nombre'], $row['cantidad']
            ]);
        }
        fclose($out);
        exit;
    }
}

// Export orders by range for a specific provider
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('export') === 'orders_by_range_provider') {
    $mode = req('mode');
    $ref = req('ref'); // YYYY-Www for week, YYYY-MM for month
    $provId = (int)req('prov_id');
    if ($provId > 0) {
        $base = filename_from_label($PROJECT_NAME);
        $start = null; $end = null; $label = '';
        if ($mode === 'week' && preg_match('/^(\d{4})-W(\d{2})$/', $ref ?? '', $m)) {
            $year = (int)$m[1]; $week = (int)$m[2];
            $start = date('Y-m-d', strtotime($year . 'W' . str_pad($week, 2, '0', STR_PAD_LEFT) . '1'));
            $end = date('Y-m-d', strtotime($year . 'W' . str_pad($week, 2, '0', STR_PAD_LEFT) . '7'));
            $label = sprintf('%d-W%02d', $year, $week);
        } elseif ($mode === 'month' && preg_match('/^(\d{4})-(\d{2})$/', $ref ?? '', $m)) {
            $year = (int)$m[1]; $month = (int)$m[2];
            $start = sprintf('%04d-%02d-01', $year, $month);
            $end = date('Y-m-t', strtotime($start));
            $label = sprintf('%04d-%02d', $year, $month);
        }
        if ($start && $end) {
            // Fetch provider name for filename
            $provName = '';
            $stN = $pdo->prepare('SELECT nombre FROM proveedores WHERE id_proveedor=?');
            $stN->execute([$provId]); $provName = (string)($stN->fetchColumn() ?: 'Proveedor');
            $file = filename_from_label($base . '_' . $provName . '_' . $label) . '.csv';
            csv_begin($file);
            $out = fopen('php://output', 'w');
            csv_put($out, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
            $sql = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor_nombre, v.vendedor,
                           i.id_producto, pr.nombre AS producto_nombre, i.cantidad
                    FROM pedidos p
                    JOIN proveedores v ON v.id_proveedor = p.id_proveedor
                    JOIN pedido_items i ON i.id_pedido = p.id_pedido
                    LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                    WHERE p.id_proveedor = ? AND p.fecha BETWEEN ? AND ?
                    ORDER BY p.fecha, p.id_pedido, i.id_item";
            $st = $pdo->prepare($sql); $st->execute([$provId,$start,$end]);
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                csv_put($out, [
                    $row['id_pedido'], $row['fecha'], $row['id_proveedor'], $row['proveedor_nombre'], $row['vendedor'],
                    $row['id_producto'], $row['producto_nombre'], $row['cantidad']
                ]);
            }
            fclose($out);
            exit;
        }
    }
}

// Export a single order by id
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('export') === 'order') {
    $orderId = (int)req('id');
    if ($orderId > 0) {
    // Fetch order date to include in filename
    $stD = $pdo->prepare('SELECT fecha FROM pedidos WHERE id_pedido = ?');
    $stD->execute([$orderId]);
    $fecha = (string)($stD->fetchColumn() ?: date('Y-m-d'));
    $base = filename_from_label($PROJECT_NAME);
    csv_begin($base . '_pedido_' . $fecha . '_id_' . $orderId . '.csv');
        $out = fopen('php://output', 'w');
        csv_put($out, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
        $sql = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor_nombre, v.vendedor,
                       i.id_producto, pr.nombre AS producto_nombre, i.cantidad
                FROM pedidos p
                JOIN proveedores v ON v.id_proveedor = p.id_proveedor
                JOIN pedido_items i ON i.id_pedido = p.id_pedido
                LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                WHERE p.id_pedido = ?
                ORDER BY i.id_item";
        $st = $pdo->prepare($sql);
        $st->execute([$orderId]);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            csv_put($out, [
                $row['id_pedido'], $row['fecha'], $row['id_proveedor'], $row['proveedor_nombre'], $row['vendedor'],
                $row['id_producto'], $row['producto_nombre'], $row['cantidad']
            ]);
        }
        fclose($out);
        exit;
    }
}

// AJAX: provider detail (products and prices for a provider)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('ajax') === 'provider_detail') {
    $provId = (int)req('prov_id');
    if ($provId > 0) {
        $st = $pdo->prepare('SELECT id_proveedor, nombre, vendedor FROM proveedores WHERE id_proveedor=? LIMIT 1');
        $st->execute([$provId]);
        $prov = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        $rows = [];
        if ($prov) {
            $st2 = $pdo->prepare('SELECT p.id_producto, p.nombre, pp.precio_unitario FROM proveedor_productos pp JOIN productos p ON p.id_producto=pp.id_producto WHERE pp.id_proveedor=? ORDER BY p.nombre');
            $st2->execute([$provId]);
            $rows = $st2->fetchAll(PDO::FETCH_ASSOC);
        }
        header('Content-Type: application/json');
        echo json_encode(['provider'=>$prov,'products'=>$rows]);
        exit;
    }
}

// AJAX endpoint to get order details
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('ajax') === 'order_detail') {
    $orderId = (int)req('id');
    header('Content-Type: application/json');
    try {
        if ($orderId > 0) {
            $sql = "SELECT pr.nombre AS producto_nombre, i.cantidad, i.precio_unitario
                    FROM pedido_items i
                    LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                    WHERE i.id_pedido = ?
                    ORDER BY pr.nombre";
            $st = $pdo->prepare($sql);
            $st->execute([$orderId]);
            $items = $st->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($items);
            exit;
        } else {
            // Responder JSON vacío para evitar errores en el frontend
            echo json_encode([]);
            exit;
        }
    } catch (Throwable $e) {
        // En caso de error de base de datos, devolver JSON con error controlado
        http_response_code(200);
        echo json_encode([]);
        exit;
    }
}

// AJAX: provider summary for a range (day/week/month) used by the modal
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('ajax') === 'provider_range') {
    $provId = (int)req('prov_id');
    $mode = req('mode');
    $ref = req('ref');
    if ($provId > 0) {
        $start=null; $end=null; $label='';
        if ($mode==='day' && preg_match('/^(\d{4}-\d{2}-\d{2})$/', $ref ?? '', $m)) {
            $start = $end = $m[1]; $label = $m[1];
        } elseif ($mode==='week' && preg_match('/^(\d{4})-W(\d{2})$/', $ref ?? '', $m)) {
            $year=(int)$m[1]; $week=(int)$m[2];
            $start = date('Y-m-d', strtotime($year . 'W' . str_pad($week,2,'0',STR_PAD_LEFT) . '1'));
            $end = date('Y-m-d', strtotime($year . 'W' . str_pad($week,2,'0',STR_PAD_LEFT) . '7'));
            $label = sprintf('%d-W%02d',$year,$week);
        } elseif ($mode==='month' && preg_match('/^(\d{4})-(\d{2})$/', $ref ?? '', $m)) {
            $year=(int)$m[1]; $month=(int)$m[2];
            $start = sprintf('%04d-%02d-01',$year,$month);
            $end = date('Y-m-t', strtotime($start));
            $label = sprintf('%04d-%02d',$year,$month);
        }
        if ($start && $end) {
            $sqlTot = "SELECT COUNT(DISTINCT p.id_pedido) pedidos, COUNT(i.id_item) items,
                              COUNT(DISTINCT i.id_producto) unique_products,
                              MAX(p.fecha) AS last_date,
                              COALESCE(SUM(i.cantidad),0) total_qty,
                              COALESCE(SUM(i.cantidad * COALESCE(i.precio_unitario,0)),0) total_amount
                       FROM pedidos p
                       LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                       WHERE p.id_proveedor=? AND p.fecha BETWEEN ? AND ?";
            $st = $pdo->prepare($sqlTot); $st->execute([$provId,$start,$end]);
            $totals = $st->fetch(PDO::FETCH_ASSOC) ?: ['pedidos'=>0,'items'=>0,'unique_products'=>0,'last_date'=>null,'total_qty'=>0,'total_amount'=>0];
            if ($mode==='day') {
                $sql = "SELECT p.id_pedido, p.fecha, COUNT(i.id_item) items,
                               COALESCE(SUM(i.cantidad),0) total_qty,
                               COALESCE(SUM(i.cantidad * COALESCE(i.precio_unitario,0)),0) total_amount
                        FROM pedidos p
                        LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                        WHERE p.id_proveedor=? AND p.fecha = ?
                        GROUP BY p.id_pedido, p.fecha
                        ORDER BY p.id_pedido";
                $st2 = $pdo->prepare($sql); $st2->execute([$provId,$start]);
                $orders = $st2->fetchAll(PDO::FETCH_ASSOC);
                header('Content-Type: application/json');
                echo json_encode(['mode'=>'day','ref'=>$label,'start'=>$start,'end'=>$end,'totals'=>$totals,'orders'=>$orders]);
                exit;
            }
            if ($mode==='week') {
                $sql = "SELECT p.fecha, COUNT(DISTINCT p.id_pedido) pedidos, COUNT(i.id_item) items,
                               COALESCE(SUM(i.cantidad),0) total_qty,
                               COALESCE(SUM(i.cantidad * COALESCE(i.precio_unitario,0)),0) total_amount
                        FROM pedidos p
                        LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                        WHERE p.id_proveedor=? AND p.fecha BETWEEN ? AND ?
                        GROUP BY p.fecha
                        ORDER BY p.fecha";
                $st2 = $pdo->prepare($sql); $st2->execute([$provId,$start,$end]);
                $daily = $st2->fetchAll(PDO::FETCH_ASSOC);
                header('Content-Type: application/json');
                echo json_encode(['mode'=>'week','ref'=>$label,'start'=>$start,'end'=>$end,'totals'=>$totals,'daily'=>$daily]);
                exit;
            }
            if ($mode==='month') {
                $sql = "SELECT YEARWEEK(p.fecha, 3) as yw, MIN(p.fecha) as start, MAX(p.fecha) as end,
                               COUNT(DISTINCT p.id_pedido) pedidos, COUNT(i.id_item) items,
                               COALESCE(SUM(i.cantidad),0) total_qty,
                               COALESCE(SUM(i.cantidad * COALESCE(i.precio_unitario,0)),0) total_amount
                        FROM pedidos p
                        LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                        WHERE p.id_proveedor=? AND p.fecha BETWEEN ? AND ?
                        GROUP BY yw
                        ORDER BY start";
                $st2 = $pdo->prepare($sql); $st2->execute([$provId,$start,$end]);
                $weeks = $st2->fetchAll(PDO::FETCH_ASSOC);
                header('Content-Type: application/json');
                echo json_encode(['mode'=>'month','ref'=>$label,'start'=>$start,'end'=>$end,'totals'=>$totals,'weeks'=>$weeks]);
                exit;
            }
        }
    }
}

// AJAX: provider aggregated product details for a period [start,end]
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && req('ajax') === 'provider_period_detail') {
    $provId = (int)req('prov_id');
    $start = req('start');
    $end = req('end');
    header('Content-Type: application/json');
    try {
        $validDates = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start ?? '') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end ?? '');
        if ($provId > 0 && $validDates) {
            $sql = "SELECT pr.nombre AS producto_nombre,
                           COALESCE(SUM(i.cantidad),0) AS total_qty,
                           COALESCE(SUM(i.cantidad * COALESCE(i.precio_unitario,0)),0) AS total_amount
                    FROM pedidos p
                    JOIN pedido_items i ON i.id_pedido = p.id_pedido
                    LEFT JOIN productos pr ON pr.id_producto = i.id_producto
                    WHERE p.id_proveedor = ? AND p.fecha BETWEEN ? AND ?
                    GROUP BY pr.nombre
                    ORDER BY pr.nombre";
            $st = $pdo->prepare($sql); $st->execute([$provId, $start, $end]);
            $items = $st->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['prov_id'=>$provId,'start'=>$start,'end'=>$end,'items'=>$items]);
            exit;
        }
        // Respuesta por defecto cuando parámetros no son válidos
        echo json_encode(['prov_id'=>$provId,'start'=>$start,'end'=>$end,'items'=>[]]);
        exit;
    } catch (Throwable $e) {
        // Ante error de DB, devolvemos estructura válida sin items
        http_response_code(200);
        echo json_encode(['prov_id'=>$provId,'start'=>$start,'end'=>$end,'items'=>[]]);
        exit;
    }
}

// Actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = post('action');
    try {
        if ($action === 'create_provider') {
            $nombre = post('prov_nombre');
            $encargado = post('prov_encargado');
            if ($nombre==='') throw new RuntimeException('Nombre requerido');
            // find or create
            $st = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE nombre=? LIMIT 1');
            $st->execute([$nombre]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) { $selectedProvId = (int)$row['id_proveedor']; $msg = 'Proveedor encontrado'; }
            else {
                $pdo->prepare('INSERT INTO proveedores (nombre, vendedor) VALUES (?, ?)')->execute([$nombre, $encargado?:null]);
                $selectedProvId = (int)$pdo->lastInsertId();
                $msg = 'Proveedor creado';
            }
            if ($encargado!=='') { $pdo->prepare('UPDATE proveedores SET vendedor=? WHERE id_proveedor=?')->execute([$encargado,$selectedProvId]); }
            $tab = post('return_tab') ?: 'proveedores';
        }
        if ($action === 'update_vendor') {
            $provId = (int)post('prov_id');
            $enc = post('prov_encargado');
            if ($provId<=0) throw new RuntimeException('Proveedor inválido');
            $pdo->prepare('UPDATE proveedores SET vendedor=? WHERE id_proveedor=?')->execute([$enc!==''?$enc:null, $provId]);
            $msg = 'Encargado actualizado';
            $selectedProvId = $provId;
            $tab = post('return_tab') ?: 'pedidos';
        }
        if ($action === 'rename_product') {
            $provId = (int)post('prov_id');
            $pid = (int)post('pid');
            $name = trim(post('name'));
            if ($provId<=0 || $pid<=0) throw new RuntimeException('Datos inválidos');
            if ($name==='') throw new RuntimeException('Nombre requerido');
            $nname = normalize_name($name);
            $pdo->prepare('UPDATE productos SET nombre=?, normalized_name=? WHERE id_producto=?')->execute([$name, $nname, $pid]);
            // ensure relation remains
            $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?,?)')->execute([$provId,$pid]);
            $msg = 'Producto renombrado';
            $selectedProvId = $provId; $tab = post('return_tab') ?: 'proveedores';
        }
    if ($action === 'add_products') {
            $provId = (int)post('prov_id');
            $list = post('prod_list');
            if ($provId<=0) throw new RuntimeException('Selecciona un proveedor');
            $lines = preg_split('/\r?\n/', (string)$list);
            $items = [];
            foreach ($lines as $ln) {
                $ln = trim($ln); if ($ln==='') continue;
                if (preg_match('/^(.*?)(?:\s*[|x;:\-]\s*|\s+)(\d+(?:[\.,]\d+)?)\s*$/iu', $ln, $m)) {
                    $nombre = trim(preg_replace('/[|x;:\-]$/','',$m[1]));
                    $cantidad = (float)str_replace(',', '.', $m[2]);
                    if ($nombre!=='') $items[] = ['nombre'=>$nombre, 'cantidad'=>$cantidad>0?$cantidad:1];
                } else {
                    $items[] = ['nombre'=>$ln, 'cantidad'=>1];
                }
            }
            if (!$items) throw new RuntimeException('No hay productos válidos');
            // upsert products + associate
            $detalles = [];
            foreach ($items as $it) {
                $nname = normalize_name($it['nombre']);
                // try normalized lookup first
                $st = $pdo->prepare('SELECT id_producto FROM productos WHERE normalized_name=? LIMIT 1');
                $st->execute([$nname]);
                $r = $st->fetch(PDO::FETCH_ASSOC);
                if ($r) { $idp = (int)$r['id_producto']; }
                else {
                    // fallback exact name
                    $st = $pdo->prepare('SELECT id_producto FROM productos WHERE nombre=? LIMIT 1');
                    $st->execute([$it['nombre']]);
                    $r = $st->fetch(PDO::FETCH_ASSOC);
                    if ($r) { $idp = (int)$r['id_producto']; }
                    else {
                        $pdo->prepare('INSERT INTO productos (nombre, normalized_name) VALUES (?, ?)')->execute([$it['nombre'], $nname]);
                        $idp = (int)$pdo->lastInsertId();
                    }
                }
                $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?,?)')->execute([$provId,$idp]);
                $detalles[] = ['id_producto'=>$idp, 'nombre'=>$it['nombre'], 'cantidad'=>$it['cantidad']];
            }
            // optional create order immediately
            if (isset($_POST['also_order'])) {
                $pdo->prepare('INSERT INTO pedidos (fecha, id_proveedor, estado) VALUES (CURDATE(), ?, ?)')->execute([$provId, 'pendiente']);
                $pedidoId = (int)$pdo->lastInsertId();
                foreach ($detalles as $d) {
                    if (($d['cantidad'] ?? 0) <= 0) continue;
                    $pdo->prepare('INSERT INTO pedido_items (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, NULL)')
                        ->execute([$pedidoId, $d['id_producto'], $d['cantidad']]);
                }
                $msg = 'Productos agregados y pedido creado #' . $pedidoId;
            } else {
                $msg = 'Productos agregados al proveedor';
            }
            $selectedProvId = $provId; $tab = post('return_tab') ?: 'proveedores';
        }
    if ($action === 'add_single_product') {
            $provId = (int)post('prov_id');
            $name = post('single_name');
            $qtyRaw = post('single_qty', '0');
            $priceRaw = post('single_price', '');
            $qty = (float)str_replace(',', '.', $qtyRaw);
            $price = $priceRaw!=='' ? (float)str_replace(',', '.', $priceRaw) : null;
            // Enforce integer CLP server-side
            if ($price !== null) {
                $price = (int)round($price);
                if ($price < 0) throw new RuntimeException('Precio inválido');
            }
            if ($provId<=0) throw new RuntimeException('Selecciona un proveedor');
            if ($name==='') throw new RuntimeException('Nombre de producto requerido');
            // upsert product
            $nname = normalize_name($name);
            $st = $pdo->prepare('SELECT id_producto FROM productos WHERE normalized_name=? LIMIT 1');
            $st->execute([$nname]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r) { $idp = (int)$r['id_producto']; }
            else {
                $st = $pdo->prepare('SELECT id_producto FROM productos WHERE nombre=? LIMIT 1');
                $st->execute([$name]);
                $r = $st->fetch(PDO::FETCH_ASSOC);
                if ($r) { $idp = (int)$r['id_producto']; }
                else { $pdo->prepare('INSERT INTO productos (nombre, normalized_name) VALUES (?, ?)')->execute([$name, $nname]); $idp = (int)$pdo->lastInsertId(); }
            }
            // associate
            $pdo->prepare('REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?,?)')->execute([$provId,$idp]);
            if ($price !== null) {
                $pdo->prepare('UPDATE proveedor_productos SET precio_unitario=? WHERE id_proveedor=? AND id_producto=?')->execute([$price,$provId,$idp]);
            }
            if ($qty > 0) { $prefillQty[$idp] = $qty; }
            $msg = 'Producto agregado al proveedor' . ($qty>0 ? ' (cantidad prellenada)' : '');
            $selectedProvId = $provId; $tab = post('return_tab') ?: 'pedidos';
        }
        if ($action === 'remove_product') {
            $provId = (int)post('prov_id');
            $pid = (int)post('pid');
            // Debug info
            error_log("DEBUG: remove_product - provId=$provId, pid=$pid");
            if ($provId<=0 || $pid<=0) throw new RuntimeException('Datos inválidos: provId=' . $provId . ', pid=' . $pid);
            $stmt = $pdo->prepare('DELETE FROM proveedor_productos WHERE id_proveedor=? AND id_producto=?');
            $stmt->execute([$provId,$pid]);
            $affected = $stmt->rowCount();
            error_log("DEBUG: Affected rows: $affected");
            $msg = 'Producto eliminado del proveedor (filas afectadas: ' . $affected . ')';
            $selectedProvId = $provId; $tab = post('return_tab') ?: 'pedidos';
        }
    if ($action === 'save_order') {
            $provId = (int)post('prov_id');
            $encargado = post('encargado');
            $orderDate = post('order_date');
            $after = post('after');
            if ($provId<=0) throw new RuntimeException('Selecciona un proveedor');
            if ($encargado!=='') { $pdo->prepare('UPDATE proveedores SET vendedor=? WHERE id_proveedor=?')->execute([$encargado,$provId]); }
            // gather quantities
            $cantidades = $_POST['cant'] ?? [];
            $ids = $_POST['pid'] ?? [];
            $items = [];
            foreach ($ids as $i=>$pid) {
                $pid = (int)$pid; $q = isset($cantidades[$i]) ? (float)$cantidades[$i] : 0;
                if ($pid>0 && $q>0) $items[] = [$pid,$q];
            }
            if (!$items) throw new RuntimeException('No hay cantidades > 0');
            // validate/order date
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate ?? '')) {
                $orderDate = date('Y-m-d');
            }
            $pdo->prepare('INSERT INTO pedidos (fecha, id_proveedor, estado) VALUES (?, ?, ?)')->execute([$orderDate, $provId, 'pendiente']);
            $pedidoId = (int)$pdo->lastInsertId();
            foreach ($items as [$pid,$q]) {
                $stp = $pdo->prepare('SELECT precio_unitario FROM proveedor_productos WHERE id_proveedor=? AND id_producto=?');
                $stp->execute([$provId,$pid]);
                $pu = $stp->fetchColumn();
                if ($pu === false || $pu === null || $pu === '') {
                    throw new RuntimeException('Hay productos con cantidad pero sin precio. Ajusta los precios en Proveedores antes de crear el pedido.');
                }
                $puVal = (float)$pu;
                $sqlIns = 'INSERT INTO pedido_items (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)';
                $stmtIns = $pdo->prepare($sqlIns);
                $stmtIns->execute([$pedidoId,$pid,$q,$puVal]);
            }
            // Append to local CSV log (one row per item)
            try {
                $csvPath = __DIR__ . '/orders.csv';
                $newFile = !file_exists($csvPath) || filesize($csvPath) === 0;
                $fh = fopen($csvPath, 'a');
                if ($fh) {
                    if ($newFile) {
                        csv_put($fh, ['order_id','order_date','provider_id','provider_name','encargado','product_id','product_name','cantidad']);
                    }
                    // get provider name
                    $provName = '';
                    $st = $pdo->prepare('SELECT nombre, vendedor FROM proveedores WHERE id_proveedor=? LIMIT 1');
                    $st->execute([$provId]);
                    $prow = $st->fetch(PDO::FETCH_ASSOC) ?: ['nombre'=>'','vendedor'=>null];
                    $provName = (string)($prow['nombre'] ?? '');
                    $provVend = (string)($prow['vendedor'] ?? '');
                    // product names cache
                    $nameCache = [];
                    foreach ($items as [$pid,$q]) {
                        if (!isset($nameCache[$pid])) {
                            $st2 = $pdo->prepare('SELECT nombre FROM productos WHERE id_producto=? LIMIT 1');
                            $st2->execute([$pid]);
                            $nameCache[$pid] = (string)(($st2->fetch(PDO::FETCH_ASSOC)['nombre'] ?? ''));
                        }
                        csv_put($fh, [$pedidoId, $orderDate, $provId, $provName, $provVend, $pid, $nameCache[$pid], $q]);
                    }
                    fclose($fh);
                }
            } catch (Throwable $e) {
                // best-effort: ignore CSV write failures
            }
            $msg = 'Pedido guardado #' . $pedidoId;
            $flashHtml = '<a class="btn btn-sm btn-outline-info" href="?export=order&id=' . (int)$pedidoId . '">⬇️ Exportar CSV de este pedido</a>';
            if ($after === 'reset') {
                header('Location: ?tab=pedidos&msg=' . urlencode($msg));
                exit;
            }
            $tab = 'pedidos';
        }
        if ($action === 'set_price') {
            $provId = (int)post('prov_id');
            $pid = (int)post('pid');
            $priceRaw = post('price', '0');
            $price = (float)str_replace(',', '.', $priceRaw);
            // Enforce integer CLP server-side
            $price = (int)round($price);
            if ($provId<=0 || $pid<=0) throw new RuntimeException('Datos inválidos');
            if ($price < 0) throw new RuntimeException('Precio inválido');
            $pdo->prepare('UPDATE proveedor_productos SET precio_unitario=? WHERE id_proveedor=? AND id_producto=?')->execute([$price,$provId,$pid]);
            $msg = 'Precio actualizado';
            $selectedProvId = $provId; $tab = post('return_tab') ?: 'pedidos';
        }
        if ($action === 'delete_order') {
            $orderId = (int)post('order_id');
            if ($orderId <= 0) throw new RuntimeException('Pedido inválido');
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM pedido_items WHERE id_pedido=?')->execute([$orderId]);
                $pdo->prepare('DELETE FROM pedidos WHERE id_pedido=?')->execute([$orderId]);
                $pdo->commit();
                $msg = 'Pedido eliminado #' . $orderId;
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            $tab = 'pedidos';
        }
        if ($action === 'delete_provider') {
            $provId = (int)post('prov_id');
            if ($provId<=0) throw new RuntimeException('Proveedor inválido');
            $pdo->beginTransaction();
            try {
                // borrar items de pedidos del proveedor
                $st = $pdo->prepare('SELECT id_pedido FROM pedidos WHERE id_proveedor=?');
                $st->execute([$provId]);
                $ids = $st->fetchAll(PDO::FETCH_COLUMN, 0);
                if ($ids) {
                    $in = implode(',', array_fill(0, count($ids), '?'));
                    $pdo->prepare("DELETE FROM pedido_items WHERE id_pedido IN ($in)")->execute($ids);
                    $pdo->prepare("DELETE FROM pedidos WHERE id_pedido IN ($in)")->execute($ids);
                }
                // borrar compras del proveedor
                $pdo->prepare('DELETE FROM compras WHERE id_proveedor=?')->execute([$provId]);
                // borrar relaciones proveedor-producto
                $pdo->prepare('DELETE FROM proveedor_productos WHERE id_proveedor=?')->execute([$provId]);
                // borrar proveedor
                $pdo->prepare('DELETE FROM proveedores WHERE id_proveedor=?')->execute([$provId]);
                $pdo->commit();
                $msg = 'Proveedor eliminado';
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            $selectedProvId = 0; $tab = post('return_tab') ?: 'proveedores';
        }
    } catch (Throwable $e) { $err = $e->getMessage(); }
}

// Load providers and current provider products
$provs = $pdo->query('SELECT id_proveedor, nombre, vendedor FROM proveedores ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
$prodRows = [];
if ($selectedProvId>0) {
    $st = $pdo->prepare('SELECT prod.id_producto, prod.nombre, pp.precio_unitario FROM proveedor_productos pp JOIN productos prod ON pp.id_producto=prod.id_producto WHERE pp.id_proveedor=? ORDER BY prod.nombre');
    $st->execute([$selectedProvId]);
    $prodRows = $st->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Local Simple - Proveedores y Pedidos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body{background:#0f172a;color:#e2e8f0}
    .card{background:#0b1220;border:1px solid #1f2937;color:#e5e7eb;border-radius:12px}
    .table-dark{--bs-table-bg:#0b1220}
    .search{background:#0f172a;border:1px solid #334155;color:#e2e8f0;border-radius:10px}
    .muted{opacity:.85}
    .toolbar{position:sticky;top:0;z-index:5;background:#0b1220;padding:0.5rem;border-bottom:1px dashed #1f2937}
    .btn-pill{border-radius:999px}
    .btn-soft{background:#0f172a;border:1px solid #334155;color:#e2e8f0}
    .btn-soft:hover{background:#111827}
    .card-header-bar{display:flex;align-items:center;justify-content:space-between;gap:.5rem;border-bottom:1px dashed #1f2937;margin:-.75rem -1rem 1rem;padding:.75rem 1rem}
    .table-hover tbody tr:hover{background:#0f172a}
    .text-ghost{opacity:.55;font-style:italic}
    .placeholder-muted::placeholder{color:#94a3b8;opacity:.55}
    .actions-col{width:1%; white-space:nowrap}
    .table thead th{border-top:0}
</style>
</head>
<body class="p-3">
<div class="container">
    <h3 class="mb-3">📦 Local Simple - Proveedores y Pedidos</h3>
    <?php if($msg): ?>
        <div class="alert alert-success py-2 d-flex align-items-center justify-content-between">
            <div><?=h($msg)?></div>
            <div><?= $flashHtml ?></div>
        </div>
    <?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger py-2"><?=h($err)?></div><?php endif; ?>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link <?= $tab==='pedidos'?'active':'' ?>" href="?tab=pedidos&prov_id=<?= $selectedProvId ?>">Pedidos</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab==='proveedores'?'active':'' ?>" href="?tab=proveedores&prov_id=<?= $selectedProvId ?>">Proveedores</a></li>
    </ul>

    <?php if ($tab==='proveedores'): ?>
        <div class="card p-3 mb-3">
        <div class="card-header-bar">
            <h5 class="mb-0">🏢 Proveedores</h5>
            <div class="d-flex gap-2 align-items-center">
                <?php if ($selectedProvId>0): ?>
                    <?php $___nm=''; foreach ($provs as $___p) { if ((int)$___p['id_proveedor']===$selectedProvId) { $___nm=$___p['nombre']; break; } } ?>
                    <span class="text-ghost d-none d-md-inline">Seleccionado: <strong><?= h($___nm) ?></strong></span>
                <?php endif; ?>
                <input id="searchProvA" class="form-control form-control-sm search" placeholder="Filtrar por proveedor o encargado..." oninput="filtrarTabla('tblProvsA', this.value)">
            </div>
        </div>
        <div class="table-responsive">
        <table class="table table-dark table-striped table-hover align-middle" id="tblProvsA">
                <thead class="table-warning">
            <tr><th>Nombre</th><th>Encargado</th><th class="actions-col text-end">Acciones</th></tr>
                </thead>
                        <tbody>
                    <tr>
                        <form method="post" class="row gx-2 gy-1">
                            <input type="hidden" name="action" value="create_provider">
                            <input type="hidden" name="return_tab" value="proveedores">
                            <td><input name="prov_nombre" class="form-control form-control-sm" placeholder="Nuevo proveedor" required></td>
                            <td><input name="prov_encargado" class="form-control form-control-sm placeholder-muted" value="" autocomplete="off" placeholder="Encargado"></td>
                                    <td class="text-end"><button class="btn btn-sm btn-success">➕ Crear</button></td>
                        </form>
                    </tr>
                    <?php foreach ($provs as $p): ?>
                    <?php $pid = (int)$p['id_proveedor']; $hasEnc = ($p['vendedor'] ?? '') !== ''; ?>
                    <tr class="<?= $pid===$selectedProvId ? 'table-active' : '' ?>" data-prov="<?= h($p['nombre']) ?>" data-enc="<?= h($p['vendedor'] ?? '') ?>">
                        <td><?= h($p['nombre']) ?></td>
                        <td>
                            <form id="enc-form-<?= $pid ?>" method="post" class="d-flex align-items-start gap-2">
                                <input type="hidden" name="action" value="update_vendor">
                                <input type="hidden" name="prov_id" value="<?= $pid ?>">
                                <input type="hidden" name="return_tab" value="proveedores">
                                <span id="enc-view-<?= $pid ?>" class="<?= $hasEnc ? '' : 'text-danger' ?>">
                                    <?= $hasEnc ? h($p['vendedor']) : 'Sin encargado asignado' ?>
                                </span>
                                <input id="enc-input-<?= $pid ?>" name="prov_encargado" class="form-control form-control-sm placeholder-muted <?= $hasEnc? '' : 'is-invalid' ?>" value="<?= h($p['vendedor'] ?? '') ?>" autocomplete="off" placeholder="Encargado" style="max-width:320px" hidden onkeydown="if(event.key==='Enter'){ event.preventDefault(); document.getElementById('enc-form-<?= $pid ?>').submit(); }">
                                <?php if(!$hasEnc): ?><div id="enc-warn-<?= $pid ?>" class="invalid-feedback d-block">No hay encargado asignado. Usa "✏️ Editar" para agregarlo.</div><?php endif; ?>
                                <button id="enc-save-<?= $pid ?>" class="btn btn-sm btn-outline-primary d-none">💾 Guardar</button>
                            </form>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="openProviderModal(<?= $pid ?>)" title="Gestionar productos y precios">📋 Ver productos</button>
                                <button type="button" class="btn btn-sm btn-outline-warning" onclick="providerEditEnc(<?= $pid ?>)" title="Editar encargado">✏️ Editar</button>
                                <form method="post" onsubmit="return confirm('¿Eliminar proveedor y sus datos?');" class="d-inline">
                                    <input type="hidden" name="action" value="delete_provider">
                                    <input type="hidden" name="prov_id" value="<?= $pid ?>">
                                    <input type="hidden" name="return_tab" value="proveedores">
                                    <button class="btn btn-sm btn-outline-danger" title="Eliminar proveedor">🗑️ Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Panel de productos removido; ahora se gestiona dentro del modal "Ver productos" -->
    <?php endif; ?>

    <?php if ($tab==='pedidos'): ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card p-3 mb-3">
                <div class="card-header-bar">
                    <h6 class="mb-0">📅 Pedidos</h6>
                </div>
                <div class="card p-2 mb-3">
                    <form method="get" class="row gx-2 gy-1 align-items-end">
                        <input type="hidden" name="tab" value="pedidos">
                        <div class="col-12 col-md-4">
                            <label class="form-label">Modo</label>
                            <select name="qmode" class="form-select" onchange="this.form.submit()">
                                <option value="day" <?= $qmode==='day'?'selected':'' ?>>Por día</option>
                                <option value="week" <?= $qmode==='week'?'selected':'' ?>>Por semana</option>
                                <option value="month" <?= $qmode==='month'?'selected':'' ?>>Por mes</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-5">
                            <?php if ($qmode==='day'): ?>
                                <label class="form-label">Día</label>
                                <input type="date" name="qdate" class="form-control" value="<?= h(req('qdate')) ?>">
                            <?php elseif ($qmode==='week'): ?>
                                <label class="form-label">Semana</label>
                                <input type="week" name="qweek" class="form-control" value="<?= h(req('qweek')) ?>">
                            <?php else: ?>
                                <label class="form-label">Mes</label>
                                <input type="month" name="qmonth" class="form-control" value="<?= h(req('qmonth')) ?>">
                            <?php endif; ?>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button class="btn btn-outline-light btn-sm">🔍 Buscar pedidos</button>
                            <?php if ($qmode==='day' && preg_match('/^\d{4}-\d{2}-\d{2}$/', req('qdate') ?? '')): ?>
                                <a class="btn btn-outline-info btn-sm" href="?export=orders_by_date&date=<?= h(req('qdate')) ?>">📄 CSV del día</a>
                            <?php elseif ($qmode==='week' && preg_match('/^\d{4}-W\d{2}$/', req('qweek') ?? '')): ?>
                                <a class="btn btn-outline-info btn-sm" href="?export=orders_by_range&mode=week&ref=<?= h(req('qweek')) ?>">📄 CSV de la semana</a>
                            <?php elseif ($qmode==='month' && preg_match('/^\d{4}-\d{2}$/', req('qmonth') ?? '')): ?>
                                <a class="btn btn-outline-info btn-sm" href="?export=orders_by_range&mode=month&ref=<?= h(req('qmonth')) ?>">📄 CSV del mes</a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php
                        $listRows = [];
                        if ($qmode==='day' && preg_match('/^\d{4}-\d{2}-\d{2}$/', req('qdate') ?? '')) {
                            $qdate = req('qdate');
                            $sqlL = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor, v.vendedor, COUNT(i.id_item) items
                                     FROM pedidos p
                                     JOIN proveedores v ON v.id_proveedor=p.id_proveedor
                                     LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                                     WHERE p.fecha=?
                                     GROUP BY p.id_pedido, p.fecha, v.nombre, v.vendedor
                                     ORDER BY p.id_pedido DESC";
                            $stL = $pdo->prepare($sqlL); $stL->execute([$qdate]);
                            $listRows = $stL->fetchAll(PDO::FETCH_ASSOC);
                        } elseif ($qmode==='week' && preg_match('/^\d{4}-W\d{2}$/', req('qweek') ?? '')) {
                            $ref = req('qweek');
                            if (preg_match('/^(\d{4})-W(\d{2})$/', $ref, $m)) {
                                $dto = new DateTime(); $dto->setISODate((int)$m[1], (int)$m[2]); $start = $dto->format('Y-m-d'); $dto->modify('+6 days'); $end = $dto->format('Y-m-d');
                                $sqlL = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor, v.vendedor, COUNT(i.id_item) items
                                         FROM pedidos p
                                         JOIN proveedores v ON v.id_proveedor=p.id_proveedor
                                         LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                                         WHERE p.fecha BETWEEN ? AND ?
                                         GROUP BY p.id_pedido, p.fecha, v.nombre, v.vendedor
                                         ORDER BY p.id_pedido DESC";
                                $stL = $pdo->prepare($sqlL); $stL->execute([$start, $end]);
                                $listRows = $stL->fetchAll(PDO::FETCH_ASSOC);
                            }
                        } elseif ($qmode==='month' && preg_match('/^\d{4}-\d{2}$/', req('qmonth') ?? '')) {
                            $start = req('qmonth') . '-01'; $end = date('Y-m-t', strtotime($start));
                            $sqlL = "SELECT p.id_pedido, p.fecha, v.id_proveedor, v.nombre AS proveedor, v.vendedor, COUNT(i.id_item) items
                                     FROM pedidos p
                                     JOIN proveedores v ON v.id_proveedor=p.id_proveedor
                                     LEFT JOIN pedido_items i ON i.id_pedido=p.id_pedido
                                     WHERE p.fecha BETWEEN ? AND ?
                                     GROUP BY p.id_pedido, p.fecha, v.nombre, v.vendedor
                                     ORDER BY p.id_pedido DESC";
                            $stL = $pdo->prepare($sqlL); $stL->execute([$start, $end]);
                            $listRows = $stL->fetchAll(PDO::FETCH_ASSOC);
                        }
                    ?>
                    <?php if (!empty($listRows)): ?>
                        <?php
                        // Group orders by provider to avoid duplicated provider names
                        $groups = [];
                        $totalOrders = 0; $totalItems = 0;
                        foreach ($listRows as $r) {
                            $pid = (int)($r['id_proveedor'] ?? 0);
                            if (!isset($groups[$pid])) {
                                $groups[$pid] = [
                                    'prov_id' => $pid,
                                    'proveedor' => (string)$r['proveedor'],
                                    'vendedor' => (string)($r['vendedor'] ?? ''),
                                    'orders' => [],
                                    'items' => 0,
                                ];
                            }
                            $groups[$pid]['orders'][] = [
                                'id_pedido' => (int)$r['id_pedido'],
                                'fecha' => (string)$r['fecha'],
                                'items' => (int)$r['items'],
                                'vendedor' => (string)($r['vendedor'] ?? ''),
                                'proveedor' => (string)$r['proveedor'],
                            ];
                            $groups[$pid]['items'] += (int)$r['items'];
                            $totalOrders++;
                            $totalItems += (int)$r['items'];
                        }
                        $refVal = $qmode==='day' ? req('qdate') : ($qmode==='week' ? req('qweek') : req('qmonth'));
                        // Sort providers alphabetically and their orders by date desc then id desc
                        $groups = array_values($groups);
                        usort($groups, function($a,$b){
                            return strcasecmp((string)$a['proveedor'], (string)$b['proveedor']);
                        });
                        foreach ($groups as &$gref) {
                            usort($gref['orders'], function($x,$y){
                                // newer first by date, then higher id first
                                $dx = strtotime((string)($x['fecha']??'')) ?: 0;
                                $dy = strtotime((string)($y['fecha']??'')) ?: 0;
                                if ($dx === $dy) return ($y['id_pedido'] <=> $x['id_pedido']);
                                return $dy <=> $dx;
                            });
                        }
                        unset($gref);
                        ?>
                        <style>
                        /* Layout polish for provider groups */
                        .orders-acc .accordion-item{border-color:rgba(255,255,255,.15);} 
                        .orders-acc .hdr{display:grid;grid-template-columns:1fr auto;column-gap:.75rem;align-items:center;padding:.25rem .75rem;min-height:48px;}
                        .orders-acc .accordion-button{padding:0;color:#fff;background-color:transparent;box-shadow:none;}
                        .orders-acc .accordion-button:focus{box-shadow:none;}
                        .orders-acc .prov-main{display:flex;align-items:center;gap:.5rem;min-width:0;}
                        .orders-acc .prov-name{flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;text-transform:uppercase;font-weight:700;}
                        .orders-acc .prov-meta{white-space:nowrap;font-size:.85rem;color:#adb5bd;}
                        .orders-acc .prov-badges{display:flex;align-items:center;gap:.5rem;white-space:nowrap;}
                        .orders-acc .prov-badges .badge{font-size:.75rem;padding:.35rem .5rem;}
                        .orders-acc .btn-actions{display:flex;gap:.5rem;justify-content:flex-end;}
                        </style>
                        <div class="accordion mt-2 orders-acc" id="ordersByProvider">
                            <?php foreach ($groups as $g): $pid=$g['prov_id']; $aid='provgrp_'.$pid; ?>
                            <div class="accordion-item bg-dark border-secondary">
                                <h2 class="accordion-header" id="h-<?= $aid ?>">
                                    <div class="hdr">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c-<?= $aid ?>" aria-expanded="false" aria-controls="c-<?= $aid ?>">
                                            <div class="prov-main">
                                                <span class="prov-name"><?= h($g['proveedor']) ?></span>
                                                <!-- Encargado oculto en la vista de Pedidos para evitar confusión -->
                                                <div class="prov-badges">
                                                    <span class="badge bg-secondary rounded-pill" title="Pedidos"><?= count($g['orders']) ?> pedidos</span>
                                                    <span class="badge bg-info text-dark rounded-pill" title="Ítems"><?= (int)$g['items'] ?> ítems</span>
                                                </div>
                                            </div>
                                        </button>
                                        <div class="btn-actions">
                                            <button class="btn btn-sm btn-outline-info" onclick="openProviderRangeModal(<?= $pid ?>, '<?= h($qmode) ?>', '<?= h($refVal) ?>', '<?= h($g['proveedor']) ?>')" title="Ver resumen del proveedor en el rango">
                                                � Resumen
                                            </button>
                                            <?php if ($refVal): ?>
                                            <a class="btn btn-sm btn-outline-info" href="?export=orders_by_range_provider&mode=<?= h($qmode) ?>&ref=<?= h($refVal) ?>&prov_id=<?= $pid ?>" title="CSV del proveedor en el rango">
                                                💾 CSV prov.
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </h2>
                                <div id="c-<?= $aid ?>" class="accordion-collapse collapse" aria-labelledby="h-<?= $aid ?>" data-bs-parent="#ordersByProvider">
                                    <div class="accordion-body py-2">
                                        <div class="table-responsive">
                                            <table class="table table-dark table-sm align-middle mb-0">
                                                <thead><tr><th style="width:80px">#</th><th style="width:120px">Fecha</th><th>Items</th><th class="text-end">Acciones</th></tr></thead>
                                                <tbody>
                                                <?php foreach ($g['orders'] as $or): ?>
                                                    <tr>
                                                        <td><?= (int)$or['id_pedido'] ?></td>
                                                        <td><?= h($or['fecha']) ?></td>
                                                        <td><?= (int)$or['items'] ?></td>
                                                        <td class="text-end">
                                                            <div class="d-inline-flex gap-1">
                                                                <button class="btn btn-sm btn-outline-primary" onclick="openOrderModal(<?= (int)$or['id_pedido'] ?>, '<?= h($or['proveedor']) ?>', '<?= h($or['vendedor'] ?: 'Sin encargado') ?>', '<?= h($or['fecha']) ?>')" title="Ver detalle completo">👁️ Ver detalle</button>
                                                                <a class="btn btn-sm btn-outline-info" href="?export=order&id=<?= (int)$or['id_pedido'] ?>" title="Exportar como CSV">📄 CSV</a>
                                                                <button class="btn btn-sm btn-outline-danger" onclick="return deleteOrder(<?= (int)$or['id_pedido'] ?>)" title="Eliminar pedido">🗑️ Eliminar</button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-ghost mt-2">Sin pedidos para el rango seleccionado</div>
                    <?php endif; ?>
                </div>
                
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">🧾 Productos del proveedor</h6>
                    <button type="button" class="btn btn-sm btn-primary" onclick="crearPedidoModal()">➕ Crear pedido (modal)</button>
                </div>
                <div class="mb-2">
                    <label class="form-label">Proveedor</label>
                    <select class="form-select form-select-sm" id="provSelect" onchange="changeProv(this.value)">
                        <option value="0" <?= $selectedProvId<=0?'selected':'' ?>>Seleccionar proveedor…</option>
                        <?php foreach ($provs as $p): $pid=(int)$p['id_proveedor']; ?>
                            <option value="<?= $pid ?>" <?= $pid===$selectedProvId?'selected':'' ?>><?= h($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="small text-ghost mt-2" id="summaryTotals">Items: 0 | Cantidad total: 0</div>
                </div>
                <?php if ($selectedProvId<=0): ?>
                    <div class="text-muted">Selecciona un proveedor y luego usa “Crear pedido”. Primero se te pedirá el día y después podrás indicar cantidades (los precios no se editan aquí).</div>
                <?php else: ?>
                    <div class="alert alert-info py-2">
                        Usa el botón “Crear pedido” para elegir el día y cargar cantidades. Aquí no se editan precios ni el catálogo del proveedor.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<style>
/* Better visibility for price inputs */
input.price-input::-webkit-outer-spin-button,
input.price-input::-webkit-inner-spin-button{ -webkit-appearance: none; margin: 0; }
input.price-input{ appearance: textfield; -moz-appearance: textfield; }
.price-group .input-group-text{ min-width: 2rem; justify-content:center; }
.price-group .btn{ min-width: 2rem; }
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filtrarTabla(tableId, q){
    const norm = (s)=> (s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const qn = norm(q||'');
    const rows = document.querySelectorAll(`#${tableId} tbody tr`);
    rows.forEach(r => {
        // prefer data attributes when available, fallback to text
        const prov = r.getAttribute('data-prov') || '';
        const enc = r.getAttribute('data-enc') || '';
        const txt = prov||enc ? `${prov} ${enc}` : (r.innerText||'');
        r.style.display = norm(txt).includes(qn) ? '' : 'none';
    });
}
function exportar(){
  const rows = document.querySelectorAll('#tbody tr');
  const out = [];
  rows.forEach(r=>{
    const name = r.cells[0].innerText.trim();
    const q = r.querySelector('input[name="cant[]"]').value;
    if (q && parseFloat(q)>0) out.push(`${name} | ${q}`);
  });
  const txt = out.join('\n');
  if (!txt){ alert('Sin cantidades'); return; }
  navigator.clipboard.writeText(txt).then(()=>alert('Copiado al portapapeles'));
}
function limpiarTodos(){ document.querySelectorAll('input[name="cant[]"]').forEach(i=>i.value=''); }
function llenarTodos(v){ document.querySelectorAll('input[name="cant[]"]').forEach(i=>i.value=v); }
    // (Encargado removido de la vista de pedidos)

// UI helpers para Pedidos: quitar fila y recalcular totales
function removeRowFromOrder(btn){
    const tr = btn.closest('tr'); if (!tr) return; tr.remove(); recalcOrderTotals();
}
function recalcOrderTotals(){
    const rows = Array.from(document.querySelectorAll('#tbody tr'));
    let items=0, qtyTotal=0, total=0;
    rows.forEach(r=>{
        const qtyEl = r.querySelector('input.order-qty');
        const priceEl = r.querySelector('input.price-input');
        if (!qtyEl || !priceEl) return;
        const q = parseFloat(qtyEl.value||'0')||0;
        const p = parseFloat(priceEl.value||'0')||0;
        if (q>0){ items++; qtyTotal += q; total += (q*p); }
    });
    const el = document.getElementById('orderTotals');
    if (el){ el.textContent = `Total ítems: ${items} | Cantidad total: ${qtyTotal} | Total: $${Math.round(total)}`; }
}
function crearPedidoModal(){
    const provSel = document.getElementById('provSelect');
    const val = provSel ? parseInt(provSel.value||'0',10) : 0;
    if (!val){ alert('Selecciona un proveedor'); return; }
    selectProvider(val);
}

// Guardar pedido y resetear interfaz para seleccionar otro proveedor
function guardarPedido(reset){
    const form = document.getElementById('formPedido');
    if (!form) return;
    // Validar: no se puede guardar si hay cantidades con precio vacío
    const rows = Array.from(document.querySelectorAll('#tbody tr'));
    for (const r of rows){
        const qtyEl = r.querySelector('input.order-qty');
        const priceEl = r.querySelector('input.price-input');
        if (!qtyEl || !priceEl) continue;
        const q = parseFloat(qtyEl.value||'0')||0;
        const p = priceEl.value;
        if (q>0 && (p==='' || p===null)){
            alert('No puedes crear un pedido con productos sin precio. Completa los precios en Proveedores.');
            return;
        }
    }
    const f = document.createElement('form');
    f.method = 'post';
    f.style.display = 'none';
    const fd = new FormData(form);
    // construir inputs ocultos con los valores actuales
    for (const [k,v] of fd.entries()){
        const inp = document.createElement('input'); inp.type='hidden'; inp.name=k; inp.value=v; f.appendChild(inp);
    }
    const after = document.createElement('input'); after.type='hidden'; after.name='after'; after.value = reset ? 'reset' : '';
    f.appendChild(after);
    document.body.appendChild(f);
    f.submit();
}

// Eliminar producto del proveedor sin anidar formularios
function doRemoveProduct(provId, pid){
    if (!confirm('¿Eliminar este producto del proveedor?')) return false;
    const form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="action" value="remove_product">
        <input type="hidden" name="return_tab" value="pedidos">
        <input type="hidden" name="prov_id" value="${provId}">
        <input type="hidden" name="pid" value="${pid}">
    `;
    document.body.appendChild(form);
    form.submit();
    return false;
}

// Eliminar un pedido completo
function deleteOrder(orderId){
    if (!confirm('¿Seguro que quieres eliminar el pedido #' + orderId + '? Esta acción no se puede deshacer.')) return false;
    const form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="action" value="delete_order">
        <input type="hidden" name="order_id" value="${orderId}">
    `;
    document.body.appendChild(form);
    form.submit();
    return false;
}

// Cambio de proveedor desde el selector
function changeProv(id){
    const url = new URL(window.location.href);
    url.searchParams.set('tab', 'pedidos');
    url.searchParams.set('prov_id', id || '0');
    url.searchParams.delete('msg');
    window.location.href = url.toString();
}
// Ir a Proveedores mostrando los productos del proveedor
function gotoProvider(id){
    const url = new URL(window.location.href);
    url.searchParams.set('tab', 'proveedores');
    url.searchParams.set('prov_id', id || '0');
    url.searchParams.delete('msg');
    window.location.href = url.toString();
}
// Eliminar producto desde la pestaña Proveedores
function doRemoveProductProv(provId, pid){
    if (!confirm('¿Eliminar este producto del proveedor?')) return false;
    const form = document.createElement('form');
    form.method = 'post';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="action" value="remove_product">
        <input type="hidden" name="return_tab" value="proveedores">
        <input type="hidden" name="prov_id" value="${provId}">
        <input type="hidden" name="pid" value="${pid}">
    `;
    document.body.appendChild(form);
    form.submit();
    return false;
}

// Renombrar producto inline en Proveedores
function provToggleEditName(pid, on){
    const v = document.getElementById(`pname-view-${pid}`);
    const i = document.getElementById(`pname-input-${pid}`);
    if (!v || !i) return;
    v.classList.toggle('d-none', !!on);
    i.classList.toggle('d-none', !on);
    if (on) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); }
    const eb = document.getElementById(`pname-edit-btn-${pid}`);
    const sb = document.getElementById(`pname-save-btn-${pid}`);
    if (eb && sb){ eb.classList.toggle('d-none', !!on); sb.classList.toggle('d-none', !on); }
}
async function provSaveName(provId, pid){
    const i = document.getElementById(`pname-input-${pid}`);
    if (!i) return;
    const name = (i.value||'').trim();
    if (!name){ alert('Nombre requerido'); return; }
    const fd = new FormData();
    fd.append('action','rename_product');
    fd.append('prov_id', String(provId));
    fd.append('pid', String(pid));
    fd.append('name', name);
    const res = await fetch(window.location.href, { method:'POST', body: fd });
    if (!res.ok){ alert('Error al renombrar'); return; }
    const v = document.getElementById(`pname-view-${pid}`);
    if (v) v.textContent = name;
    provToggleEditName(pid, false);
}

// Toggle edición de precio en Proveedores
function provEditPrice(pid, on){
    const inp = document.querySelector(`input.price-input[data-pid="${pid}"]`);
    if (!inp) return;
    inp.readOnly = !on ? true : false;
    const eb = document.getElementById(`pprice-edit-btn-${pid}`);
    const sb = document.getElementById(`pprice-save-btn-${pid}`);
    if (eb && sb){ eb.classList.toggle('d-none', !!on); sb.classList.toggle('d-none', !on); }
    if (on) inp.focus();
}

// Totales en vivo de items y cantidades
function updateTotals(){
    const qtyInputs = Array.from(document.querySelectorAll('input[name="cant[]"]'));
    const used = qtyInputs.filter(i => i.value && parseFloat(i.value) > 0);
    const items = used.length;
    const total = used.reduce((s,i)=> s + (parseFloat(i.value)||0), 0);
    const el = document.getElementById('summaryTotals');
    if (el) el.textContent = `Items: ${items} | Cantidad total: ${Math.round(total)}`;
}

document.addEventListener('input', (e)=>{
    if (e.target && e.target.name === 'cant[]') updateTotals();
});

document.addEventListener('DOMContentLoaded', updateTotals);

// Setear precio unitario vía POST
async function setPrice(provId, pid, value){
    const v = (value||'').trim();
    if (v === '') return; // permitir limpiar manualmente si se desea añadir luego
    let num = parseFloat(v.replace(',', '.'));
    if (isNaN(num) || num < 0) { alert('Precio inválido'); return; }
    // normalizar a pesos enteros CLP
    num = Math.round(num);
    try {
        const fd = new FormData();
        fd.append('action','set_price');
        fd.append('prov_id', String(provId));
        fd.append('pid', String(pid));
        fd.append('price', String(num));
        const res = await fetch(window.location.href, { method:'POST', body: fd });
    if (!res.ok) throw new Error('Error al guardar precio');
    // Normalizar a entero
        const inp = document.querySelector(`input.price-input[data-pid="${pid}"]`);
    if (inp) inp.value = String(num);
    } catch (e) {
        alert('No se pudo guardar el precio');
        console.error(e);
    }
}

function providerEditEnc(provId){
    const view = document.getElementById(`enc-view-${provId}`);
    const inp = document.getElementById(`enc-input-${provId}`);
    const save = document.getElementById(`enc-save-${provId}`);
    const warn = document.getElementById(`enc-warn-${provId}`);
    if (!inp || !view || !save) return;
    view.hidden = true;
    inp.hidden = false;
    if (warn) warn.classList.add('d-none');
    save.classList.remove('d-none');
    // focus at end
    inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length);
}

function toggleEditPrice(pid, editable){
    const inp = document.querySelector(`input.price-input[data-pid="${pid}"]`);
    if (!inp) return;
    inp.readOnly = !editable ? true : false;
    if (editable) inp.focus();
}

async function saveRowPrice(provId, pid){
    const inp = document.querySelector(`input.price-input[data-pid="${pid}"]`);
    if (!inp) return;
    await setPrice(provId, pid, inp.value);
    // Ocultar edición en ambas vistas (pedidos/proveedores)
    toggleEditPrice(pid, false);
    provEditPrice(pid, false);
}

// Accelerated +/- for price inputs (CLP integers)
let _nudgeTimer=null, _nudgeStepIdx=0, _nudgeCounts=0;
// Single tap = 1; hold ramps: 100, 200, 500, 1000, 10000
const NUDGE_STEPS=[1,100,200,500,1000,10000];
function _applyNudge(input, dir){
    const cur = parseInt(input.value||'0',10) || 0;
    const delta = NUDGE_STEPS[Math.min(_nudgeStepIdx, NUDGE_STEPS.length-1)] * dir;
    let next = cur + delta; if (next<0) next=0;
    input.value = String(next);
}
function _startHold(btn, dir, selector){
    const input = btn.parentElement.querySelector(selector);
    if (!input || input.readOnly) return;
    // single tap nudge (1 peso)
    const cur = parseInt(input.value||'0',10) || 0;
    let next = cur + dir; if (next<0) next=0; input.value = String(next);
    // start hold ramp
    _nudgeStepIdx = 1; // start from 100 on hold
    _nudgeCounts=0;
    const tick = ()=>{
        _nudgeCounts++;
        if (_nudgeCounts%6===0 && _nudgeStepIdx<NUDGE_STEPS.length-1) _nudgeStepIdx++; // ramp every ~6 ticks
        _applyNudge(input, dir);
        _nudgeTimer = setTimeout(tick, 80); // fast repeat
    };
    btn.onmouseup = btn.onmouseleave = btn.ontouchend = _stopHold;
    _nudgeTimer = setTimeout(tick, 300); // delay before rapid-fire
}
function _stopHold(){ if (_nudgeTimer) { clearTimeout(_nudgeTimer); _nudgeTimer=null; } }
function priceNudge(btn, dir){ _startHold(btn, dir, 'input.price-input'); }
function ppPriceNudge(btn, dir){ _startHold(btn, dir, 'input.pp-price'); }

// Optional enhancement: prevent empty submit if no change (progressive enhancement)
document.addEventListener('submit', (e)=>{
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (!form.id || !form.id.startsWith('enc-form-')) return;
    const pid = form.id.replace('enc-form-','');
    const input = document.getElementById(`enc-input-${pid}`);
    const view = document.getElementById(`enc-view-${pid}`);
    if (input && view && input.value.trim() === (view.textContent||'').trim()) {
        // allow submit anyway; server-side PRG actualizará el estado
    }
});

// Modal: Detalle por proveedor en semana/mes
const providerRangeModalHtml = `
<div class="modal fade" id="providerRangeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-info" id="prm-title">Detalle proveedor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="prm-summary" class="mb-2 small text-muted"></div>
                <div id="prm-body">Cargando…</div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>`;
document.body.insertAdjacentHTML('beforeend', providerRangeModalHtml);
let providerRangeModal;
function ensureProviderRangeModal(){ if (!providerRangeModal) providerRangeModal = new bootstrap.Modal(document.getElementById('providerRangeModal')); }

async function openProviderRangeModal(provId, mode, ref, provName){
    ensureProviderRangeModal();
    window.__prmProvId = provId;
    const modeLabel = mode==='day'?'Día':(mode==='week'?'Semana':'Mes');
    document.getElementById('prm-title').textContent = `${provName} — ${modeLabel}`;
    const prmSum = document.getElementById('prm-summary');
    if (prmSum) { prmSum.textContent=''; prmSum.style.display='none'; }
    document.getElementById('prm-body').textContent = 'Cargando…';
    providerRangeModal.show();
    try{
        const res = await fetch(`?ajax=provider_range&prov_id=${provId}&mode=${mode}&ref=${encodeURIComponent(ref)}`);
        if(!res.ok) throw new Error('HTTP error');
        const data = await res.json();
        const t = data.totals || {pedidos:0, items:0, total_qty:0, total_amount:0, unique_products:0, last_date:null};
        const fmtCLP = (n)=> {
            const v = Math.round(Number(n||0));
            return '$ ' + v.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };
        const valClass = (n)=> {
            const v = Number(n||0);
            if (v < 0) return 'text-danger';
            if (v === 0) return 'text-secondary';
            return 'text-success';
        };
        const qtyStr = String(Math.round(Number(t.total_qty||0)));
        const amtStr = fmtCLP(t.total_amount||0);
        const avgTicket = (t.pedidos||0) > 0 ? fmtCLP((t.total_amount||0)/(t.pedidos||0)) : fmtCLP(0);
        const uniq = Number(t.unique_products||0);
        const lastDate = t.last_date ? String(t.last_date) : '';
        document.getElementById('prm-summary').innerHTML = `
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <div>Pedidos: <span class="badge bg-secondary">${t.pedidos||0}</span></div>
                <div>Cantidad: <span class="fw-bold text-white">${qtyStr}</span></div>
                <div>Total: <span class="fw-bold text-white">${amtStr}</span></div>
                <div>Promedio por pedido: <span class="fw-bold text-white">${avgTicket}</span></div>
                <div>Productos distintos: <span class="fw-bold text-white">${uniq}</span></div>
                ${lastDate ? `<div>Último pedido: <span class="text-white">${lastDate}</span></div>`:''}
            </div>`;
        if (data.mode === 'day') {
            // Tabla sin ID de pedido; filas clic/dblclick expanden el detalle del pedido
            const rows = (data.orders||[]).map(o=>{
                const qty = String(Math.round(Number(o.total_qty||0)));
                const amt = fmtCLP(o.total_amount||0);
                return `<tr class="prm-order" data-orderid="${o.id_pedido}"><td>${o.fecha}</td><td class="text-end">${o.items}</td><td class="text-end ${valClass(o.total_qty)}">${qty}</td><td class="text-end ${valClass(o.total_amount)}">${amt}</td></tr>
                        <tr class="prm-order-detail d-none" data-for="${o.id_pedido}"><td colspan="4" class="bg-dark">
                            <div class="table-responsive"><table class="table table-dark table-sm mb-0">
                                <thead><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Precio $</th><th class="text-end">Subtotal $</th></tr></thead>
                                <tbody id="prm-order-body-${o.id_pedido}"><tr><td colspan="4" class="text-center text-ghost">Cargando…</td></tr></tbody>
                            </table></div>
                        </td></tr>`;
            }).join('');
            const footer = `<tr class="table-secondary"><td class="text-end fw-bold">Totales</td><td class="text-end fw-bold">${t.pedidos||0}</td><td class="text-end fw-bold ${valClass(t.total_qty)}">${qtyStr}</td><td class="text-end fw-bold ${valClass(t.total_amount)}">${amtStr}</td></tr>`;
            document.getElementById('prm-body').innerHTML = `
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle">
                        <thead><tr><th>Fecha</th><th class="text-end">Items</th><th class="text-end">Cantidad</th><th class="text-end">Total $</th></tr></thead>
                        <tbody>${rows || '<tr><td colspan="4" class="text-center text-ghost">Sin datos</td></tr>'}${rows? footer:''}</tbody>
                    </table>
                </div>`;
        } else if (data.mode === 'week') {
            // Daily breakdown with clickable rows to expand product details for that day
            const rows = (data.daily||[]).map(d=>{
                const qty = String(Math.round(Number(d.total_qty||0)));
                const amt = fmtCLP(d.total_amount||0);
                const day = d.fecha;
                return `<tr class="prm-day" data-day="${day}"><td>${day}</td><td class="text-end">${d.pedidos}</td><td class="text-end ${valClass(d.total_qty)}">${qty}</td><td class="text-end ${valClass(d.total_amount)}">${amt}</td></tr>
                        <tr class="prm-detail d-none" data-for="${day}"><td colspan="4" class="bg-dark">
                            <div class="p-2 small text-muted">Click nuevamente para ocultar detalle</div>
                            <div class="table-responsive"><table class="table table-dark table-sm mb-0">
                            <thead><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Subtotal $</th></tr></thead>
                            <tbody id="prm-detail-body-${day}"><tr><td colspan="3" class="text-center text-ghost">Cargando…</td></tr></tbody>
                            </table></div>
                        </td></tr>`;
            }).join('');
            const footer = `<tr class="table-secondary"><td class="text-end fw-bold">Totales</td><td class="text-end fw-bold">${t.pedidos||0}</td><td class="text-end fw-bold ${valClass(t.total_qty)}">${qtyStr}</td><td class="text-end fw-bold ${valClass(t.total_amount)}">${amtStr}</td></tr>`;
            document.getElementById('prm-body').innerHTML = `
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle">
                        <thead><tr><th>Día</th><th class="text-end">Pedidos</th><th class="text-end">Cantidad</th><th class="text-end">Total $</th></tr></thead>
                        <tbody>${rows || '<tr><td colspan="4" class="text-center text-ghost">Sin datos</td></tr>'}${rows? footer:''}</tbody>
                    </table>
                </div>`;
    } else if (data.mode === 'month') {
            // Weekly breakdown inside the month, plus overall totals
            const rows = (data.weeks||[]).map(w=>{
                const qty = String(Math.round(Number(w.total_qty||0)));
                const amt = fmtCLP(w.total_amount||0);
                return `<tr><td>${w.start} → ${w.end}</td><td class="text-end">${w.pedidos}</td><td class="text-end ${valClass(w.total_qty)}">${qty}</td><td class="text-end ${valClass(w.total_amount)}">${amt}</td></tr>`;
            }).join('');
            const footer = `<tr class="table-secondary"><td class="text-end fw-bold">Totales</td><td class="text-end fw-bold">${t.pedidos||0}</td><td class="text-end fw-bold ${valClass(t.total_qty)}">${qtyStr}</td><td class="text-end fw-bold ${valClass(t.total_amount)}">${amtStr}</td></tr>`;
            document.getElementById('prm-body').innerHTML = `
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle">
                        <thead><tr><th>Semana</th><th class="text-end">Pedidos</th><th class="text-end">Cantidad</th><th class="text-end">Total $</th></tr></thead>
                        <tbody>${rows || '<tr><td colspan="4" class="text-center text-ghost">Sin datos</td></tr>'}${rows? footer:''}</tbody>
                    </table>
                </div>`;
        } else {
            document.getElementById('prm-body').textContent = 'Sin datos';
        }
    }catch(e){
        document.getElementById('prm-body').innerHTML = '<div class="text-danger">Error al cargar el detalle</div>';
        console.error(e);
    }
    // Wire click-to-expand for daily rows (no order id shown)
    const container = document.getElementById('prm-body');
    container.querySelectorAll('tr.prm-day').forEach(tr=>{
        tr.addEventListener('click', async ()=>{
            const day = tr.getAttribute('data-day');
            const detailRow = container.querySelector(`tr.prm-detail[data-for="${day}"]`);
            if (!detailRow) return;
            const isHidden = detailRow.classList.contains('d-none');
            container.querySelectorAll('tr.prm-detail').forEach(r=> r.classList.add('d-none'));
            if (!isHidden){ return; }
            detailRow.classList.remove('d-none');
            // Load aggregated product details for that day
            try{
                const url = `?ajax=provider_period_detail&prov_id=${encodeURIComponent(String(window.__prmProvId||''))}&start=${encodeURIComponent(day)}&end=${encodeURIComponent(day)}`;
                const res = await fetch(url);
                if(!res.ok) throw new Error('HTTP error');
                const det = await res.json();
                const body = container.querySelector(`#prm-detail-body-${day}`);
                const rows = (det.items||[]).map(it=>{
                    const q = String(Math.round(Number(it.total_qty||0)));
                    const a = fmtCLP(it.total_amount||0);
                    return `<tr><td>${escapeHtml(it.producto_nombre||'')}</td><td class="text-end">${q}</td><td class="text-end">${a}</td></tr>`;
                }).join('');
                body.innerHTML = rows || '<tr><td colspan="3" class="text-center text-ghost">Sin productos</td></tr>';
            }catch(e){
                const body = container.querySelector(`#prm-detail-body-${day}`);
                if (body) body.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Error</td></tr>';
                console.error(e);
            }
        });
    });

    // Wire click-to-expand for day mode orders (toggle inline details without showing order ID)
    container.querySelectorAll('tr.prm-order').forEach(tr => {
        tr.addEventListener('click', async () => {
            const orderId = tr.getAttribute('data-orderid');
            const detailRow = container.querySelector(`tr.prm-order-detail[data-for="${orderId}"]`);
            if (!detailRow) return;
            const isHidden = detailRow.classList.contains('d-none');
            // Close other open order details
            container.querySelectorAll('tr.prm-order-detail').forEach(r => r.classList.add('d-none'));
            if (!isHidden) { return; }
            detailRow.classList.remove('d-none');

            const tbody = container.querySelector(`#prm-order-body-${orderId}`);
            if (!tbody) return;
            // Avoid reloading if we already fetched once
            if (tbody.dataset.loaded === '1') return;
            try {
                const res = await fetch(`?ajax=order_detail&id=${encodeURIComponent(orderId)}`);
                if (!res.ok) throw new Error('HTTP error');
                const items = await res.json();
                const rows = (items || []).map(it => {
                    const qty = Math.round(Number(it.cantidad || 0));
                    const pu = it.precio_unitario != null ? Math.round(Number(it.precio_unitario || 0)) : 0;
                    const subtotal = qty * pu;
                    return `<tr><td>${escapeHtml(it.producto_nombre || '')}</td><td class="text-end">${qty}</td><td class="text-end">${fmtCLP(pu)}</td><td class="text-end">${fmtCLP(subtotal)}</td></tr>`;
                }).join('');
                tbody.innerHTML = rows || '<tr><td colspan="4" class="text-center text-ghost">Sin productos</td></tr>';
                tbody.dataset.loaded = '1';
            } catch (e) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error</td></tr>';
                console.error(e);
            }
        });
        // Support double-click as an alternative gesture
        tr.addEventListener('dblclick', async () => {
            const orderId = tr.getAttribute('data-orderid');
            const detailRow = container.querySelector(`tr.prm-order-detail[data-for="${orderId}"]`);
            if (!detailRow) return;
            const isHidden = detailRow.classList.contains('d-none');
            container.querySelectorAll('tr.prm-order-detail').forEach(r => r.classList.add('d-none'));
            if (!isHidden) { return; }
            detailRow.classList.remove('d-none');

            const tbody = container.querySelector(`#prm-order-body-${orderId}`);
            if (!tbody) return;
            if (tbody.dataset.loaded === '1') return;
            try {
                const res = await fetch(`?ajax=order_detail&id=${encodeURIComponent(orderId)}`);
                if (!res.ok) throw new Error('HTTP error');
                const items = await res.json();
                const rows = (items || []).map(it => {
                    const qty = Math.round(Number(it.cantidad || 0));
                    const pu = it.precio_unitario != null ? Math.round(Number(it.precio_unitario || 0)) : 0;
                    const subtotal = qty * pu;
                    return `<tr><td>${escapeHtml(it.producto_nombre || '')}</td><td class=\"text-end\">${qty}</td><td class=\"text-end\">${fmtCLP(pu)}</td><td class=\"text-end\">${fmtCLP(subtotal)}</td></tr>`;
                }).join('');
                tbody.innerHTML = rows || '<tr><td colspan=\"4\" class=\"text-center text-ghost\">Sin productos</td></tr>';
                tbody.dataset.loaded = '1';
            } catch (e) {
                tbody.innerHTML = '<tr><td colspan=\"4\" class=\"text-center text-danger\">Error</td></tr>';
                console.error(e);
            }
        });
    });
}
</script>

<!-- Modal de Detalle del Pedido -->
<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-warning" id="orderDetailModalLabel">
                    📦 Detalle del Pedido
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-secondary border-0 h-100">
                            <div class="card-body">
                                <h6 class="card-title text-info mb-3">ℹ️ Información General</h6>
                                <div class="info-item mb-2">
                                    <span class="text-muted">Pedido #:</span>
                                    <strong id="modal-order-id" class="text-warning ms-2">-</strong>
                                </div>
                                <div class="info-item mb-2">
                                    <span class="text-muted">Proveedor:</span>
                                    <strong id="modal-provider" class="text-light ms-2">-</strong>
                                </div>
                                <div class="info-item mb-2">
                                    <span class="text-muted">Encargado:</span>
                                    <strong id="modal-vendor" class="text-light ms-2">-</strong>
                                </div>
                                <div class="info-item">
                                    <span class="text-muted">Fecha:</span>
                                    <strong id="modal-date" class="text-light ms-2">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-secondary border-0 h-100">
                            <div class="card-body">
                                <h6 class="card-title text-info mb-3">📊 Resumen</h6>
                                <div class="info-item mb-2">
                                    <span class="text-muted">Total productos:</span>
                                    <strong id="modal-total-products" class="text-white ms-2">-</strong>
                                </div>
                                <div class="info-item">
                                    <span class="text-muted">Total cantidades:</span>
                                    <strong id="modal-total-quantities" class="text-white ms-2">-</strong>
                                </div>
                                <div class="info-item mt-2">
                                    <span class="text-muted">Total valor:</span>
                                    <strong id="modal-total-amount" class="text-white ms-2">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card bg-secondary border-0">
                    <div class="card-header bg-dark border-secondary">
                        <h6 class="mb-0 text-info">📋 Productos Pedidos</h6>
                    </div>
                    <div class="card-body p-0">
                        <div id="modal-products-container" class="products-container">
                            <div class="text-center p-4">
                                <div class="spinner-border text-info" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p class="mt-2 text-muted">Cargando productos...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <a id="modal-export-btn" href="#" class="btn btn-outline-info">
                    💾 Exportar CSV
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
// Clase para manejar el modal del pedido - Patrón Singleton
class OrderDetailModal {
    constructor() {
        this.modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
        this.isLoading = false;
    }

    async open(orderId, provider, vendor, date) {
        if (this.isLoading) return;
        
        // Actualizar información general
        document.getElementById('modal-order-id').textContent = orderId;
        document.getElementById('modal-provider').textContent = provider;
        document.getElementById('modal-vendor').textContent = vendor;
        document.getElementById('modal-date').textContent = date;
        document.getElementById('modal-export-btn').href = `?export=order&id=${orderId}`;
        
        // Mostrar modal
        this.modal.show();
        
        // Cargar productos
        await this.loadProducts(orderId);
    }

    async loadProducts(orderId) {
        this.isLoading = true;
        const container = document.getElementById('modal-products-container');
        
        try {
            const response = await fetch(`?ajax=order_detail&id=${orderId}`);
            if (!response.ok) throw new Error('Error en la respuesta del servidor');
            
            const products = await response.json();
            this.renderProducts(products);
            
        } catch (error) {
            console.error('Error cargando productos:', error);
            container.innerHTML = `
                <div class="text-center p-4">
                    <div class="text-danger">
                        <h6>❌ Error cargando productos</h6>
                        <p class="mb-0">Intenta nuevamente más tarde</p>
                    </div>
                </div>
            `;
        } finally {
            this.isLoading = false;
        }
    }

    renderProducts(products) {
        const container = document.getElementById('modal-products-container');
        
        if (!products || products.length === 0) {
            container.innerHTML = `
                <div class="text-center p-4">
                    <div class="text-muted">
                        <h6>📭 Sin productos</h6>
                        <p class="mb-0">Este pedido no tiene productos asociados</p>
                    </div>
                </div>
            `;
            return;
        }

        // Calcular totales
        const totalProducts = products.length;
    const totalQuantities = products.reduce((sum, p) => sum + Math.round(parseFloat(p.cantidad || 0) || 0), 0);
        const totalAmount = products.reduce((sum, p) => {
            const qty = parseFloat(p.cantidad || 0) || 0;
            const pu = p.precio_unitario != null ? Math.round(parseFloat(p.precio_unitario)) : 0;
            return sum + (qty * pu);
        }, 0);

        const fmtCLP = (n)=>{
            const v = Math.round(Number(n||0));
            return '$ ' + v.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };
        const setClass = (el, val) => {
            el.classList.remove('text-secondary','text-danger','text-primary','text-success','text-white');
            const v = Number(val||0);
            if (v < 0) el.classList.add('text-danger');
            else if (v === 0) el.classList.add('text-secondary');
            else el.classList.add('text-white');
        };

        // Actualizar resumen
        document.getElementById('modal-total-products').textContent = totalProducts;
        const qtyEl = document.getElementById('modal-total-quantities');
    qtyEl.textContent = String(totalQuantities);
        setClass(qtyEl, totalQuantities);
        const amtEl = document.getElementById('modal-total-amount');
        amtEl.textContent = fmtCLP(totalAmount);
        setClass(amtEl, totalAmount);

        // Renderizar lista de productos
        const productsHtml = products.map(product => {
            const qty = Math.round(parseFloat(product.cantidad || 0) || 0);
            const puRaw = product.precio_unitario;
            const pu = puRaw != null ? Math.round(parseFloat(puRaw)) : null;
            const subtotal = (pu ? pu : 0) * qty;
            const linePrice = pu != null ? fmtCLP(pu) : '—';
            const lineSubtotal = fmtCLP(subtotal);
            return `
            <div class="product-item border-bottom border-secondary">
                <div class="d-flex justify-content-between align-items-center p-3">
                    <div class="product-info flex-grow-1">
                        <h6 class="mb-1 text-light">${this.escapeHtml(product.producto_nombre || 'Sin nombre')}</h6>
                        <small class="text-muted">Cantidad × Precio = Subtotal · ${qty} × ${linePrice} = <strong>${lineSubtotal}</strong></small>
                    </div>
                    <div class="quantity-badge">
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                            ${qty}
                        </span>
                    </div>
                </div>
            </div>
        `}).join('');

        container.innerHTML = `
            <div class="products-list">
                ${productsHtml}
            </div>
        `;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Instancia global del modal
const orderModal = new OrderDetailModal();

// Función global para abrir el modal
function openOrderModal(orderId, provider, vendor, date) {
    orderModal.open(orderId, provider, vendor, date);
}

// CSS adicional para el modal
const modalStyles = `
<style>
.products-container {
    max-height: 400px;
    overflow-y: auto;
}
.product-item:last-child {
    border-bottom: none !important;
}
.quantity-badge .badge {
    font-size: 0.9rem;
    min-width: 60px;
}
.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-content {
    border-radius: 12px;
}
.card {
    border-radius: 8px;
}
</style>
`;

// Inyectar estilos
document.head.insertAdjacentHTML('beforeend', modalStyles);
</script>

<!-- Modal de Detalle del Proveedor -->
<div class="modal fade" id="providerDetailModal" tabindex="-1" aria-labelledby="providerDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-info" id="providerDetailModalLabel">🏢 Proveedor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="prov-info" class="mb-3 text-muted">Cargando…</div>
                <div class="table-responsive">
                    <table class="table table-dark table-striped table-bordered align-middle">
                        <thead class="table-warning"><tr><th>Producto</th><th width="220">Precio</th><th class="text-end" width="300">Acciones</th></tr></thead>
                        <tbody id="prov-products"><tr><td colspan="3" class="text-center text-ghost">Cargando…</td></tr></tbody>
                    </table>
                </div>
                <div class="border-top pt-3 mt-2">
                    <form id="prov-add-form" class="row g-2 align-items-end">
                        <div class="col-md-7">
                            <label class="form-label">Nuevo producto</label>
                            <input id="prov-add-name" class="form-control" placeholder="Ej: Café molido 250g" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Precio</label>
                            <input id="prov-add-price" type="number" step="1" min="0" class="form-control" placeholder="0">
                        </div>
                        <div class="col-md-2 text-end">
                            <button id="prov-add-btn" class="btn btn-success mt-4" type="submit">➕ Agregar</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
    </div>

<script>
let providerModal;
function ensureProviderModal(){
    if (!providerModal) providerModal = new bootstrap.Modal(document.getElementById('providerDetailModal'));
}
async function openProviderModal(provId){
    ensureProviderModal();
    document.getElementById('prov-info').textContent = 'Cargando…';
    document.getElementById('prov-products').innerHTML = '<tr><td colspan="3" class="text-center text-ghost">Cargando…</td></tr>';
    providerModal.show();
    try{
        const res = await fetch(`?ajax=provider_detail&prov_id=${provId}`);
        if (!res.ok) throw new Error('HTTP error');
        const data = await res.json();
        const prov = data.provider || {};
        document.getElementById('providerDetailModalLabel').textContent = `🏢 ${prov.nombre || 'Proveedor'}`;
        document.getElementById('prov-info').innerHTML = `Encargado: <strong>${(prov.vendedor||'–')}</strong>`;
        const rows = (data.products||[]).map(p=>{
            const price = (p.precio_unitario!=null) ? String(Math.round(parseFloat(p.precio_unitario))) : '';
            return `<tr data-pid="${p.id_producto}">
                <td>
                    <span id="md-pname-view-${p.id_producto}">${escapeHtml(p.nombre||'')}</span>
                    <input id="md-pname-input-${p.id_producto}" class="form-control form-control-sm d-none" value="${escapeHtml(p.nombre||'')}" style="max-width:420px" />
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">$</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" tabindex="-1" onmousedown="ppPriceNudge(this, -1)" ontouchstart="ppPriceNudge(this, -1)">−</button>
                        <input type="number" step="1" min="0" class="form-control form-control-sm md-price pp-price" value="${price}" ${price? 'readonly':''} placeholder="0" style="max-width:220px;font-weight:700;font-family:SFMono-Regular,Menlo,Monaco,Consolas,monospace;text-align:right;">
                        <button type="button" class="btn btn-outline-secondary btn-sm" tabindex="-1" onmousedown="ppPriceNudge(this, +1)" ontouchstart="ppPriceNudge(this, +1)">+</button>
                    </div>
                </td>
                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <button id="md-name-edit-${p.id_producto}" type="button" class="btn btn-outline-warning" onclick="mdToggleEditName(${provId}, ${p.id_producto}, true)">✏️ Editar nombre</button>
                        <button id="md-name-save-${p.id_producto}" type="button" class="btn btn-success d-none" onclick="mdSaveName(${provId}, ${p.id_producto})">💾 Guardar nombre</button>
                        <button id="md-price-edit-${p.id_producto}" type="button" class="btn btn-outline-primary ${price? '':'d-none'}" onclick="mdEditPrice(${p.id_producto}, true)">✏️ Editar precio</button>
                        <button id="md-price-save-${p.id_producto}" type="button" class="btn btn-outline-success ${price? 'd-none':''}" onclick="mdSavePrice(${provId}, ${p.id_producto})">💾 Guardar precio</button>
                        <button type="button" class="btn btn-outline-danger" onclick="mdRemove(${provId}, ${p.id_producto})">🗑️ Eliminar</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
        document.getElementById('prov-products').innerHTML = rows || '<tr><td colspan="3" class="text-center text-ghost">Sin productos</td></tr>';

        // Wire add form
        const addForm = document.getElementById('prov-add-form');
        addForm.onsubmit = async (e)=>{
            e.preventDefault();
            const name = (document.getElementById('prov-add-name').value||'').trim();
            const price = (document.getElementById('prov-add-price').value||'').trim();
            if (!name){ alert('Nombre requerido'); return; }
            const fd = new FormData();
            fd.append('action','add_single_product');
            fd.append('prov_id', String(provId));
            fd.append('single_name', name);
            fd.append('single_price', price);
            fd.append('return_tab','proveedores');
            const res2 = await fetch(window.location.href, { method:'POST', body: fd });
            if (!res2.ok){ alert('Error al agregar'); return; }
            // Reload modal content
            openProviderModal(provId);
        };
    }catch(err){
        document.getElementById('prov-info').textContent = 'Error al cargar proveedor';
        document.getElementById('prov-products').innerHTML = '<tr><td colspan="3" class="text-center text-danger">Error</td></tr>';
        console.error(err);
    }
}
function escapeHtml(t){ const d=document.createElement('div'); d.textContent=t; return d.innerHTML; }

// Modal helpers: nombre
function mdToggleEditName(provId, pid, on){
    const v = document.getElementById(`md-pname-view-${pid}`);
    const i = document.getElementById(`md-pname-input-${pid}`);
    const eb = document.getElementById(`md-name-edit-${pid}`);
    const sb = document.getElementById(`md-name-save-${pid}`);
    if (!v || !i) return;
    v.classList.toggle('d-none', !!on);
    i.classList.toggle('d-none', !on);
    if (eb && sb){ eb.classList.toggle('d-none', !!on); sb.classList.toggle('d-none', !on); }
    if (on){ i.focus(); i.setSelectionRange(i.value.length, i.value.length); }
}
async function mdSaveName(provId, pid){
    const i = document.getElementById(`md-pname-input-${pid}`);
    if (!i) return;
    const name = (i.value||'').trim();
    if (!name){ alert('Nombre requerido'); return; }
    const fd = new FormData(); fd.append('action','rename_product'); fd.append('prov_id', String(provId)); fd.append('pid', String(pid)); fd.append('name', name);
    const res = await fetch(window.location.href, { method:'POST', body: fd });
    if (!res.ok){ alert('Error al renombrar'); return; }
    const v = document.getElementById(`md-pname-view-${pid}`); if (v) v.textContent = name;
    mdToggleEditName(provId, pid, false);
}

// Modal helpers: precio
function mdEditPrice(pid, on){
    const row = document.querySelector(`#prov-products tr[data-pid="${pid}"]`);
    if (!row) return;
    const inp = row.querySelector('.md-price');
    const eb = document.getElementById(`md-price-edit-${pid}`);
    const sb = document.getElementById(`md-price-save-${pid}`);
    if (!inp) return;
    inp.readOnly = !on ? true : false;
    if (eb && sb){ eb.classList.toggle('d-none', !!on); sb.classList.toggle('d-none', !on); }
    if (on) inp.focus();
}
async function mdSavePrice(provId, pid){
    const row = document.querySelector(`#prov-products tr[data-pid="${pid}"]`);
    if (!row) return;
    const inp = row.querySelector('.md-price');
    let num = parseFloat((inp.value||'').replace(',','.'));
    if (isNaN(num) || num<0){ alert('Precio inválido'); return; }
    num = Math.round(num);
    const fd = new FormData(); fd.append('action','set_price'); fd.append('prov_id', String(provId)); fd.append('pid', String(pid)); fd.append('price', String(num));
    const res = await fetch(window.location.href, { method:'POST', body: fd }); if (!res.ok){ alert('Error guardando precio'); return; }
    inp.value = String(num); inp.readOnly = true; mdEditPrice(pid, false);
}
async function mdRemove(provId, pid){
    if (!confirm('¿Eliminar este producto del proveedor?')) return;
    const fd = new FormData();
    fd.append('action','remove_product');
    fd.append('prov_id', String(provId));
    fd.append('pid', String(pid));
    fd.append('return_tab','proveedores');
    const res = await fetch(window.location.href, { method:'POST', body: fd });
    if (!res.ok){ alert('Error al eliminar'); return; }
    // Refresh list in modal
    openProviderModal(provId);
}
</script>

<!-- Modal de Pedido por Proveedor (selección) -->
<div class="modal fade" id="pedidoProveedorModal" tabindex="-1" aria-labelledby="pedidoProveedorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-warning" id="pedidoProveedorModalLabel">📦 Pedido</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 align-items-end mb-2">
                    <div class="col-md-3">
                        <label class="form-label">Día del pedido</label>
                        <input id="pp-date" type="date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" autofocus>
                    </div>
                    <div class="col-md-5">
                        <div class="small text-muted">Proveedor</div>
                        <div id="pp-prov" class="h6 mb-0">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">Encargado</div>
                        <div class="d-flex align-items-center gap-2">
                            <input id="pp-encargado" class="form-control form-control-sm" value="" readonly>
                            <button class="btn btn-sm btn-outline-primary" id="pp-edit-enc" onclick="toggleEncargadoEdit(true)">✏️ Editar</button>
                            <button class="btn btn-sm btn-success d-none" id="pp-save-enc" onclick="saveEncargado()">💾 Guardar</button>
                        </div>
                        <div id="pp-enc-warn" class="text-danger small mt-1 d-none">Sin encargado asignado. Presiona "✏️ Editar" para agregarlo.</div>
                    </div>
                </div>

                <div class="row g-2 align-items-end mb-2">
                    <div class="col-md-8">
                        <label class="form-label">Agregar producto</label>
                        <select id="pp-add-select" class="form-select form-select-sm"><option value="">Seleccionar…</option></select>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="button" class="btn btn-sm btn-success mt-4" onclick="ppAddSelected()">➕ Agregar</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-striped table-bordered align-middle">
                        <thead class="table-warning"><tr><th>Producto</th><th width="140">Precio</th><th width="140">Cantidad</th><th class="actions-col text-end">Acciones</th></tr></thead>
                        <tbody id="pp-body"><tr><td colspan="4" class="text-center text-ghost">No has agregado productos al pedido.</td></tr></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-light" onclick="guardarPedidoDesdeModal()">💾 Guardar pedido</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
let pedidoModal; let currentProvId = 0;
function ensurePedidoModal(){ if (!pedidoModal) pedidoModal = new bootstrap.Modal(document.getElementById('pedidoProveedorModal')); }
async function selectProvider(provId){
    currentProvId = provId; ensurePedidoModal();
    // cargar datos proveedor + productos
    document.getElementById('pp-body').innerHTML = '<tr><td colspan="4" class="text-center text-ghost">No has agregado productos al pedido.</td></tr>';
    try {
        const res = await fetch(`?ajax=provider_detail&prov_id=${provId}`);
        if (!res.ok) throw new Error('HTTP error');
        const data = await res.json();
        const prov = data.provider || {};
        document.getElementById('pedidoProveedorModalLabel').textContent = `📦 Pedido - ${prov.nombre||''}`;
        document.getElementById('pp-prov').textContent = prov.nombre || '';
    const encEl = document.getElementById('pp-encargado');
    encEl.value = (prov.vendedor||'');
    const warn = document.getElementById('pp-enc-warn');
    const hasEnc = !!(prov.vendedor && String(prov.vendedor).trim() !== '');
    encEl.classList.toggle('is-invalid', !hasEnc);
    warn.classList.toggle('d-none', hasEnc);
        // guardar catálogo en memoria y llenar combo agregar
        window.currentProvProducts = Array.isArray(data.products) ? data.products : [];
        const sel = document.getElementById('pp-add-select');
        sel.innerHTML = '<option value="">Seleccionar…</option>' + window.currentProvProducts.map(p=>`<option value="${p.id_producto}">${escapeHtml(p.nombre||'')}</option>`).join('');
        // foco en fecha primero
        setTimeout(()=>{ const d=document.getElementById('pp-date'); if(d) d.focus(); }, 50);
        pedidoModal.show();
    } catch(e) {
        alert('No se pudo cargar el proveedor');
        console.error(e);
    }
}
function toggleEncargadoEdit(on){
    const inp = document.getElementById('pp-encargado');
    document.getElementById('pp-edit-enc').classList.toggle('d-none', !!on);
    document.getElementById('pp-save-enc').classList.toggle('d-none', !on);
    inp.readOnly = !on;
    if (on) inp.focus();
}
async function saveEncargado(){
    const val = document.getElementById('pp-encargado').value || '';
    const fd = new FormData();
    fd.append('action','update_vendor'); fd.append('prov_id', String(currentProvId)); fd.append('prov_encargado', val);
    await fetch(window.location.href, { method:'POST', body: fd });
    toggleEncargadoEdit(false);
    const encEl = document.getElementById('pp-encargado');
    const warn = document.getElementById('pp-enc-warn');
    const hasEnc = !!(val && String(val).trim() !== '');
    encEl.classList.toggle('is-invalid', !hasEnc);
    warn.classList.toggle('d-none', hasEnc);
}
function ppAddSelected(){
    const sel = document.getElementById('pp-add-select');
    const val = sel ? sel.value : '';
    if (!val) return;
    const pid = String(val);
    const exists = document.querySelector(`#pp-body tr[data-pid="${pid}"]`);
    const prod = (window.currentProvProducts||[]).find(p=> String(p.id_producto)===pid);
    if (!prod){ alert('Producto no encontrado'); return; }
    const price = prod.precio_unitario!=null ? Math.round(parseFloat(prod.precio_unitario)) : null;
    if (price==null){ alert('Este producto no tiene precio. Ajusta el precio en Proveedores antes de agregarlo al pedido.'); return; }
    if (exists){
        // solo enfocar cantidad existente
        const q = exists.querySelector('.pp-qty'); if (q){ q.focus(); q.select(); }
        sel.value='';
        return;
    }
    const tbody = document.getElementById('pp-body');
    // limpiar placeholder
    if (tbody.children.length===1 && tbody.firstElementChild && tbody.firstElementChild.querySelector('.text-ghost')){
        tbody.innerHTML='';
    }
    const tr = document.createElement('tr'); tr.setAttribute('data-pid', pid);
    tr.innerHTML = `
        <td>${escapeHtml(prod.nombre||'')}</td>
        <td>
            <div class="input-group input-group-sm">
                <span class="input-group-text">$</span>
                <input type="number" class="form-control pp-price" value="${price}" readonly style="max-width:120px;font-weight:700;font-family:SFMono-Regular,Menlo,Monaco,Consolas,monospace;text-align:right;">
            </div>
        </td>
        <td><input type="number" step="1" min="0" class="form-control form-control-sm pp-qty" value="1"></td>
        <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="ppRemoveFromOrder(this)">🗑️ Quitar</button>
        </td>`;
    tbody.appendChild(tr);
    const q = tr.querySelector('.pp-qty'); if (q) q.focus();
    sel.value='';
}
function ppRemoveFromOrder(btn){
    const tr = btn.closest('tr'); if (!tr) return; tr.remove();
    const tbody = document.getElementById('pp-body');
    if (!tbody.querySelector('tr')){
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-ghost">No has agregado productos al pedido.</td></tr>';
    }
}
async function guardarPedidoDesdeModal(){
    // construimos un POST como save_order
    const date = document.getElementById('pp-date').value || '<?= date('Y-m-d') ?>';
    const rows = Array.from(document.querySelectorAll('#pp-body tr[data-pid]'));
    if (rows.length===0){ alert('Agrega al menos un producto al pedido'); return; }
    const form = document.createElement('form'); form.method='post'; form.style.display='none';
    form.innerHTML = `<input type="hidden" name="action" value="save_order"><input type="hidden" name="prov_id" value="${currentProvId}"><input type="hidden" name="order_date" value="${date}"><input type="hidden" name="after" value="reset">`;
    rows.forEach(r=>{
        const pid = r.getAttribute('data-pid'); const qty = r.querySelector('.pp-qty').value || '';
        const i1 = document.createElement('input'); i1.type='hidden'; i1.name='pid[]'; i1.value=pid; form.appendChild(i1);
        const i2 = document.createElement('input'); i2.type='hidden'; i2.name='cant[]'; i2.value=qty; form.appendChild(i2);
    });
    document.body.appendChild(form); form.submit();
}
</script>
</body></html>
