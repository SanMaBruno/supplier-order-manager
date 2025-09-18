<?php
require_once 'config/database.php';

try {
    $pdo = db_pdo();
    
    echo "Creando tabla proveedor_productos...\n";
    
    // Crear tabla de asociación
    $sql = "CREATE TABLE IF NOT EXISTS proveedor_productos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        id_proveedor INT NOT NULL,
        id_producto INT NOT NULL,
        FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
        UNIQUE KEY unique_proveedor_producto (id_proveedor, id_producto)
    )";
    
    $pdo->exec($sql);
    echo "Tabla proveedor_productos creada.\n";
    
    // Verificar si ya hay datos
    $count = $pdo->query("SELECT COUNT(*) FROM proveedor_productos")->fetchColumn();
    echo "Asociaciones existentes: $count\n";
    
    if ($count == 0) {
        echo "Insertando asociaciones...\n";
        
        // HIPER LIMPIO (id_proveedor = 1) - productos 1-26
        $pdo->exec("INSERT INTO proveedor_productos (id_proveedor, id_producto) 
                   SELECT 1, id_producto FROM productos WHERE id_producto BETWEEN 1 AND 26");
        
        // COLUN (id_proveedor = 2) - productos 27-43
        $pdo->exec("INSERT INTO proveedor_productos (id_proveedor, id_producto) 
                   SELECT 2, id_producto FROM productos WHERE id_producto BETWEEN 27 AND 43");
        
        // ORDENES (id_proveedor = 3) - productos 44-66
        $pdo->exec("INSERT INTO proveedor_productos (id_proveedor, id_producto) 
                   SELECT 3, id_producto FROM productos WHERE id_producto BETWEEN 44 AND 66");
        
        $count = $pdo->query("SELECT COUNT(*) FROM proveedor_productos")->fetchColumn();
        echo "Asociaciones insertadas: $count\n";
    }
    
    // Mostrar algunas asociaciones de ejemplo
    echo "\nAsociaciones de ejemplo:\n";
    $stmt = $pdo->query("SELECT pp.id_proveedor, p.nombre as proveedor, COUNT(*) as productos 
                        FROM proveedor_productos pp 
                        JOIN proveedores p ON pp.id_proveedor = p.id_proveedor 
                        GROUP BY pp.id_proveedor");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$row['proveedor']}: {$row['productos']} productos\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
