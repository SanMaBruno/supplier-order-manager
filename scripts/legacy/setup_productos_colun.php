<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    echo "<h2>🥛 Configurando Productos de COLUN</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Crear tabla de relación si no existe (ajustada al esquema actual: id_proveedor / id_producto)
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        PRIMARY KEY (id_proveedor, id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Asegurar proveedor COLUN
    $stmt = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1");
    $stmt->execute(['COLUN']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->prepare("INSERT INTO proveedores (nombre, vendedor) VALUES (?, ?)")
            ->execute(['COLUN', 'Sin encargado asignado']);
        $proveedorId = (int)$pdo->lastInsertId();
        echo "<p>✅ Proveedor COLUN creado (id_proveedor=$proveedorId)</p>";
    } else {
        $proveedorId = (int)$row['id_proveedor'];
        echo "<p>✅ Proveedor COLUN encontrado (id_proveedor=$proveedorId)</p>";
    }

    // Lista EXACTA solicitada por el usuario para COLUN (nombre, unidad=NULL, categoria='COLUN')
    $productosColun = [
        ['Colun 200 chocolate original', null, 'COLUN'],
        ['Crema', null, 'COLUN'],
        ['Jugo premium naranja 330 ml', null, 'COLUN'],
        ['Jugo premium piña 330 ml', null, 'COLUN'],
        ['Leche descremada s/lactosa 1lt mid', null, 'COLUN'],
        ['Leche entera', null, 'COLUN'],
        ['Leche s/lactosa descremada 1lt', null, 'COLUN'],
        ['Leche s/lactosa entera 1lt', null, 'COLUN'],
        ['Leche s/lactosa semidescremada 1lt', null, 'COLUN'],
        ['Leche semidescremada s/lactosa 1lt mid', null, 'COLUN'],
        ['Mantequilla 250gr', null, 'COLUN'],
        ['Queso azul los alpes 100 gr', null, 'COLUN'],
        ['Queso iws cheddar 160 gr', null, 'COLUN'],
        ['Queso ranco laminado 5kg', null, 'COLUN'],
        ['Queso reggto rall 40', null, 'COLUN'],
        ['Yoghurt fusion 140 cer chocolate', null, 'COLUN'],
        ['Yoghurt fusion 140 hoj maiz', null, 'COLUN'],
    ];

    // Limpiar asociaciones previas
    $stmt = $pdo->prepare("DELETE FROM proveedor_productos WHERE id_proveedor = ?");
    $stmt->execute([$proveedorId]);
    echo "<p>🧹 Asociaciones anteriores eliminadas</p>";

    // Insertar productos si no existen y asociarlos
    $insertados = 0; $asociados = 0;
    foreach ($productosColun as [$nombre, $unidad, $categoria]) {
        // Verificar si el producto ya existe por nombre
        $stmt = $pdo->prepare("SELECT id_producto FROM productos WHERE nombre = ? LIMIT 1");
        $stmt->execute([$nombre]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            $pdo->prepare("INSERT INTO productos (nombre, unidad, categoria) VALUES (?, ?, ?)")
                ->execute([$nombre, $unidad, $categoria]);
            $productoId = (int)$pdo->lastInsertId();
            $insertados++;
        } else {
            $productoId = (int)$prod['id_producto'];
        }
        // Asociar
        $pdo->prepare("REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)")
            ->execute([$proveedorId, $productoId]);
        $asociados++;
    }

    echo "<p>✅ Productos insertados: $insertados | Asociaciones creadas: $asociados</p>";

    // Verificación
    $stmt = $pdo->prepare(
        "SELECT p.id_producto, p.nombre, p.unidad, p.categoria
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
        echo "<li>" . htmlspecialchars($p['nombre']) . " (" . htmlspecialchars((string)$p['unidad']) . ")</li>";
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
