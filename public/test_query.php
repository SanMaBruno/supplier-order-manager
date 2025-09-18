<?php
require_once '../config/database.php';

try {
    $pdo = db_pdo();
    
    echo "<h1>Test Directo del Endpoint</h1>";
    
    // Probar la misma consulta que usa el endpoint
    $sql = "SELECT 
                p.id_proveedor, p.nombre as proveedor_nombre, p.vendedor,
                prod.id_producto, prod.nombre as producto_nombre, prod.unidad, prod.categoria
            FROM proveedores p
            LEFT JOIN proveedor_productos pp ON p.id_proveedor = pp.id_proveedor
            LEFT JOIN productos prod ON pp.id_producto = prod.id_producto
            ORDER BY p.id_proveedor, prod.nombre";
    
    echo "<h2>Query SQL:</h2>";
    echo "<code>$sql</code>";
    
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Resultados Raw:</h2>";
    echo "<p>Total de filas: " . count($rows) . "</p>";
    
    if (count($rows) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Proveedor</th><th>Encargado</th><th>Producto</th><th>Unidad</th></tr>";
        foreach ($rows as $row) {
            echo "<tr>";
            echo "<td>{$row['proveedor_nombre']}</td>";
            echo "<td>{$row['vendedor']}</td>";
            echo "<td>{$row['producto_nombre']}</td>";
            echo "<td>{$row['unidad']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h2>Procesamiento como en el endpoint:</h2>";
    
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
    
    echo "<h3>JSON Result:</h3>";
    echo "<pre>" . json_encode(array_values($resultado), JSON_PRETTY_PRINT) . "</pre>";
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
