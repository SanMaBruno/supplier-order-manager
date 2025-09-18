<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    echo "<h2>☕️ Configurando Productos de BIDFOOD</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Crear tabla de relación si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        PRIMARY KEY (id_proveedor, id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Asegurar proveedor BIDFOOD
    $stmt = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1");
    $stmt->execute(['BIDFOOD']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->prepare("INSERT INTO proveedores (nombre, vendedor, categoria) VALUES (?, ?, ?)")
            ->execute(['BIDFOOD', 'Sin encargado asignado', 'Café, Chocolatería y Panadería']);
        $proveedorId = (int)$pdo->lastInsertId();
        echo "<p>✅ Proveedor BIDFOOD creado (id_proveedor=$proveedorId)</p>";
    } else {
        $proveedorId = (int)$row['id_proveedor'];
        echo "<p>✅ Proveedor BIDFOOD encontrado (id_proveedor=$proveedorId)</p>";
    }

    // Lista de productos proporcionada por el usuario
    $productos = [
        'Café Kimbo en grano extra cream (60% robusta - 40% arabica) 6 x 1kg',
        'Chocolate de leche 33% sicao 1 x 10kg',
        'Chocolate callebaut semi amargo 54.5% 2x10 kg',
        'Croissant recto bridor 60x80 gr',
        'Chocolate callebaut blanco 28% 2 x 10kg',
        'Chocolate blanco 33% sicao 1x10kg',
        'Chocolate callebaut leche 33.6% 2x10kg',
        'Syrup vainilla monin 1x750 ml',
        'Cepillo de grupo 1x1 unidad',
        'Syrup avellana monin 1x750 ml',
        'Cobertura chocolate de leche sicao 1x10 kg',
        'Cobertura chocolate blanco sicao 1x10 kg',
        'Cobertura sicao semi amargo caja 10 kg (granel)',
        'Chocolate amargo 58% sicao 1x10 kg',
        'Syrup amareto monin 1x750 ml',
        'Syrup vainilla sin azucar monin 1x750 ml',
        'Syrup almendra monin 1x750 ml',
        'Café kimbo en grano prestige (80% arabica - 20% robusta) 6x1 kg',
        'Mini croissant 225x25gr',
        'Café kimbo molido descafeinado 1x226.8 gr',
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
                ->execute([$nombre, null, 'BIDFOOD']);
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
