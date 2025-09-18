<?php
require_once '../config/database.php';

try {
    $pdo = db_pdo();
    
    echo "<h1>Verificación de Base de Datos</h1>";
    
    // Verificar tablas existentes
    echo "<h2>Tablas existentes:</h2>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    
    // Verificar proveedores
    echo "<h2>Proveedores:</h2>";
    $proveedores = $pdo->query("SELECT * FROM proveedores")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($proveedores as $proveedor) {
        echo "<p><strong>{$proveedor['nombre']}</strong> (ID: {$proveedor['id_proveedor']}) - Encargado: {$proveedor['vendedor']}</p>";
    }
    
    // Verificar productos
    echo "<h2>Productos (primeros 10):</h2>";
    $productos = $pdo->query("SELECT * FROM productos LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($productos as $producto) {
        echo "<p>ID: {$producto['id_producto']} - {$producto['nombre']}</p>";
    }
    
    // Verificar tabla de asociaciones
    if (in_array('proveedor_productos', $tables)) {
        echo "<h2>Asociaciones proveedor-producto:</h2>";
        $asociaciones = $pdo->query("SELECT COUNT(*) as total FROM proveedor_productos")->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total de asociaciones: {$asociaciones['total']}</p>";
        
        $ejemplos = $pdo->query("
            SELECT p.nombre as proveedor, pr.nombre as producto 
            FROM proveedor_productos pp 
            JOIN proveedores p ON pp.id_proveedor = p.id_proveedor 
            JOIN productos pr ON pp.id_producto = pr.id_producto 
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($ejemplos as $ejemplo) {
            echo "<p>{$ejemplo['proveedor']} -> {$ejemplo['producto']}</p>";
        }
    } else {
        echo "<p><strong>❌ Tabla proveedor_productos NO existe</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
