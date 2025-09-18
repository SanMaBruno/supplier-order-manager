<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    echo "<h2>🥤 Configurando Productos de COCA COLA</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Crear tabla de relación si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        PRIMARY KEY (id_proveedor, id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Asegurar proveedor COCA COLA (coincide con PROVEEDORES_REQUERIDOS)
    $stmt = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1");
    $stmt->execute(['COCA COLA']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->prepare("INSERT INTO proveedores (nombre, vendedor, categoria) VALUES (?, ?, ?)")
            ->execute(['COCA COLA', 'Sin encargado asignado', 'Bebidas y Aguas']);
        $proveedorId = (int)$pdo->lastInsertId();
        echo "<p>✅ Proveedor COCA COLA creado (id_proveedor=$proveedorId)</p>";
    } else {
        $proveedorId = (int)$row['id_proveedor'];
        echo "<p>✅ Proveedor COCA COLA encontrado (id_proveedor=$proveedorId)</p>";
    }

    // Lista de productos (según datos proporcionados)
    $productos = [
        'Benedictino con gas x 6 pet 500cc',
        'Sprite x 6 lata 350cc',
        'Benedictino sin gas x 6 pet 500cc',
        'Coca cola x 6 lata 350cc',
        'Coca cola sin azucar x 6 lata 350cc',
        'Fanta naranja full sugar x 6 lata 350cc',
        'Sprite ice sin azucar x 6 lata 350cc',
        'Aquarius manzana ligth x 6 pet 500cc',
        'Aquarius pera ligth x 6 pet 500cc',
        'Fanta naranja zero+vitam c x 6 lata 350cc',
        'Coca cola sin azucar x 6 lata 473cc',
        'Fanta pomelo full sugar x 6 lata 350cc',
        'Sprite zero x 6 lata 350cc',
        'Benedictino pera x 6 pet 500cc',
        'Schweppes tonica x 6 pet 1.5 lt',
        'Schweppes ginger ale x pet 1.5 lt',
    ];

    // Limpiar asociaciones previas del proveedor (opcional)
    $pdo->prepare("DELETE FROM proveedor_productos WHERE id_proveedor = ?")->execute([$proveedorId]);
    echo "<p>🧹 Asociaciones anteriores eliminadas</p>";

    $insertados = 0; $asociados = 0;
    foreach ($productos as $nombre) {
        // Verificar si existe producto por nombre
        $stmt = $pdo->prepare("SELECT id_producto FROM productos WHERE nombre = ? LIMIT 1");
        $stmt->execute([$nombre]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            $pdo->prepare("INSERT INTO productos (nombre, unidad, categoria) VALUES (?, ?, ?)")
                ->execute([$nombre, null, 'COCA COLA']);
            $productoId = (int)$pdo->lastInsertId();
            $insertados++;
        } else {
            $productoId = (int)$prod['id_producto'];
        }

        // Asociar con proveedor
        $pdo->prepare("REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)")
            ->execute([$proveedorId, $productoId]);
        $asociados++;
    }

    echo "<p>✅ Productos insertados: $insertados | Asociaciones creadas: $asociados</p>";

    // Verificación
    $stmt = $pdo->prepare(
        "SELECT p.id_producto, p.nombre
         FROM productos p
         INNER JOIN proveedor_productos pp ON pp.id_producto = p.id_producto
         WHERE pp.id_proveedor = ?
         ORDER BY p.nombre"
    );
    $stmt->execute([$proveedorId]);
    $verif = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>🔍 Verificación final (" . count($verif) . ")</h3>";
    echo "<ul>";
    foreach ($verif as $p) {
        echo "<li>" . htmlspecialchars($p['nombre']) . "</li>";
    }
    echo "</ul>";

    echo "<p><a href='index.html' style='background:#0d6efd;color:#fff;padding:8px 14px;border-radius:6px;text-decoration:none;'>Ir a la app</a></p>";

} catch (Throwable $e) {
    echo "<div style='color: red; padding: 20px; background: #ffe6e6; border-radius: 8px;'>";
    echo "<h3>❌ Error:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "</div>";
}
?>
