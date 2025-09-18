<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    echo "<h2>🧀 Configurando Productos de HOLZAPFEL</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Crear tabla de relación si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        PRIMARY KEY (id_proveedor, id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Asegurar proveedor HOLZAPFEL
    $stmt = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1");
    $stmt->execute(['HOLZAPFEL']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->prepare("INSERT INTO proveedores (nombre, vendedor, categoria) VALUES (?, ?, ?)")
            ->execute(['HOLZAPFEL', 'Sin encargado asignado', 'Abarrotes y Lácteos']);
        $proveedorId = (int)$pdo->lastInsertId();
        echo "<p>✅ Proveedor HOLZAPFEL creado (id_proveedor=$proveedorId)</p>";
    } else {
        $proveedorId = (int)$row['id_proveedor'];
        echo "<p>✅ Proveedor HOLZAPFEL encontrado (id_proveedor=$proveedorId)</p>";
    }

    // Lista de productos proporcionada por el usuario
    $productos = [
        'Azucar flor camsa 10 x 1 kg',
        'Azucar flor iansa 20 x 500gr',
        'Azucar iansa 20 x 1kg',
        'Azucar iansa 5 kg',
        'Azucar iansa rubia stick 800 x 5gr ppk',
        'Azucar iansa stick 800 x ppk',
        'Azucar la patrona 10 x 1kg',
        'Crema spray hopla 12 x 250 ml',
        'Elixir dilmah green x 1 lt',
        'Queso las parcelas mantecoso 1 x 10 kg',
        'Queso las parcelas mantecoso barra 4 x 3 kg',
        'Te dilmah ceylan supreme 100 x 2g',
        'Te dilmah lima/limon 25 x 2g',
        'Te dilmah mango/frutilla 25 x 2g',
        'Te dilmah negro aran/vain 25 x 2g',
        'Te dilmah negro caramelo 25 x 2g',
        'Te dilmah negro earl grey 100 x 2g',
        'Te dilmah negro english break 100 x 2g',
        'Te dilmah negro frambuesa 25 x 2g',
        'Te dilmah negro maz, canela, vainilla 25 unidades',
        'Te dilmah variety deliciousness 12 x 20 unidades',
        'Yoghurt griegos oikos natural s/a 48 x 150 g',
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
                ->execute([$nombre, null, 'HOLZAPFEL']);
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
