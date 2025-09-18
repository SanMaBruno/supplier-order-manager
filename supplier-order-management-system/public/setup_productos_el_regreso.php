<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    $PROV = 'EL REGRESO';
    echo "<h2>🍺 Configurando Productos de $PROV</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Crear tabla de relación si no existe
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedor_productos (
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        PRIMARY KEY (id_proveedor, id_producto)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Asegurar proveedor
    $stmt = $pdo->prepare("SELECT id_proveedor FROM proveedores WHERE nombre = ? LIMIT 1");
    $stmt->execute([$PROV]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->prepare("INSERT INTO proveedores (nombre, vendedor, categoria) VALUES (?, ?, ?)")
            ->execute([$PROV, 'Sin encargado asignado', 'Bebidas / Kombucha / Cervezas']);
        $proveedorId = (int)$pdo->lastInsertId();
        echo "<p>✅ Proveedor $PROV creado (id_proveedor=$proveedorId)</p>";
    } else {
        $proveedorId = (int)$row['id_proveedor'];
        echo "<p>✅ Proveedor $PROV encontrado (id_proveedor=$proveedorId)</p>";
    }

    // Lista exacta provista
    $productos = [
        'Empaque y distribucion barril 30 lt',
        'Empaque y distribucion lata kombuchay ginger local',
        'Hazy IPA barril 30 lt',
        'Kolsch barril 30 lt',
        'Kombucha berry menta lata 354 cm3',
        'Kombucha maqui hop lata 354 cm3',
        'Kombucha maracuya Cardomo Lata 354 cm3',
    ];

    // Limpiar asociaciones previas
    $pdo->prepare("DELETE FROM proveedor_productos WHERE id_proveedor = ?")->execute([$proveedorId]);
    echo "<p>🧹 Asociaciones anteriores eliminadas</p>";

    $insertados = 0; $asociados = 0;
    foreach ($productos as $nombre) {
        $stmt = $pdo->prepare("SELECT id_producto FROM productos WHERE nombre = ? LIMIT 1");
        $stmt->execute([$nombre]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            $pdo->prepare("INSERT INTO productos (nombre, unidad, categoria) VALUES (?, ?, ?)")
                ->execute([$nombre, null, $PROV]);
            $productoId = (int)$pdo->lastInsertId();
            $insertados++;
        } else {
            $productoId = (int)$prod['id_producto'];
        }
        $pdo->prepare("REPLACE INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)")
            ->execute([$proveedorId, $productoId]);
        $asociados++;
    }

    echo "<p>✅ Productos insertados: $insertados | Asociaciones creadas: $asociados</p>";

    // Verificación
    $stmt = $pdo->prepare(
        "SELECT p.id_producto, p.nombre FROM productos p
         INNER JOIN proveedor_productos pp ON pp.id_producto = p.id_producto
         WHERE pp.id_proveedor = ? ORDER BY p.nombre"
    );
    $stmt->execute([$proveedorId]);
    $verif = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>🔍 Verificación final (" . count($verif) . ")</h3><ul>";
    foreach ($verif as $p) echo "<li>" . htmlspecialchars($p['nombre']) . "</li>";
    echo "</ul>";

    echo "<p><a href='index.html?proveedor=" . rawurlencode($PROV) . "' style='background:#0d6efd;color:#fff;padding:8px 14px;border-radius:6px;text-decoration:none;'>Ir a la app</a></p>";

} catch (Throwable $e) {
    echo "<div style='color: red; padding: 20px; background: #ffe6e6; border-radius: 8px;'>";
    echo "<h3>❌ Error:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "</div>";
}
?>
