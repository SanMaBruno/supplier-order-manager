<?php
require_once '../config/database.php';

try {
    $pdo = db_pdo();
    
    echo "<h1>Configuración Completa de HIPER LIMPIO</h1>";
    
    // 1. Limpiar todo
    echo "<h2>Paso 1: Limpiando datos existentes...</h2>";
    $pdo->exec("DROP TABLE IF EXISTS proveedor_productos");
    $pdo->exec("DELETE FROM productos");
    $pdo->exec("DELETE FROM proveedores");
    echo "✅ Datos limpiados<br>";
    
    // 2. Crear tabla de asociación
    echo "<h2>Paso 2: Creando tabla de asociación...</h2>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS proveedor_productos (
            id INT PRIMARY KEY AUTO_INCREMENT,
            id_proveedor INT NOT NULL,
            id_producto INT NOT NULL,
            FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
            FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
            UNIQUE KEY unique_proveedor_producto (id_proveedor, id_producto)
        )
    ");
    echo "✅ Tabla proveedor_productos creada<br>";
    
    // 3. Insertar HIPER LIMPIO
    echo "<h2>Paso 3: Insertando HIPER LIMPIO...</h2>";
    $pdo->exec("
        INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones) 
        VALUES ('HIPER LIMPIO', 'geraldine@hiperlimpio.com', 'Geraldine', 'Lunes', 1, 'Limpieza y Envases', 'Proveedor de productos de limpieza y envases kraft')
    ");
    echo "✅ HIPER LIMPIO insertado<br>";
    
    // 4. Insertar productos exactos
    echo "<h2>Paso 4: Insertando productos exactos...</h2>";
    $productos = [
        'Bidon de cloro',
        'Bolsas de papel grande y mediana',
        'Bolsas de papel T100',
        'Bombillas negras papel 200 unidades',
        'Caja kraft 1 roll',
        'Caja kraft 2 roll',
        'Caja kraft 3500 ml',
        'Cuchara madera',
        'Envase kraft ensaladas',
        'Envase kraft huevo',
        'Envase kraft muesli',
        'Lavaloza Bidon',
        'Limpia pisos bidon',
        'Limpia vidrios bidon',
        'Mangas desechables 100 unidades',
        'Masking tape x 10',
        'Paños para piso',
        'Porta vasos café',
        'Porta vasos café para calor',
        'Revolvedores',
        'Sponex x 6',
        'Tenedor madera',
        'Vaso 12 y 8 oz doble capa con tapa',
        'Vaso de 500cc con tapa jugo',
        'Vaso de espresso',
        'Vaso jugo de naranja con tapa'
    ];
    
    foreach ($productos as $producto) {
        $stmt = $pdo->prepare("INSERT INTO productos (nombre, unidad, categoria) VALUES (?, 'unidades', 'Limpieza')");
        $stmt->execute([$producto]);
    }
    echo "✅ " . count($productos) . " productos insertados<br>";
    
    // 5. Crear asociaciones
    echo "<h2>Paso 5: Creando asociaciones...</h2>";
    $pdo->exec("
        INSERT INTO proveedor_productos (id_proveedor, id_producto) 
        SELECT 1, id_producto FROM productos
    ");
    echo "✅ Asociaciones creadas<br>";
    
    // 6. Verificar todo
    echo "<h2>Paso 6: Verificación final...</h2>";
    
    $proveedorCount = $pdo->query("SELECT COUNT(*) FROM proveedores")->fetchColumn();
    $productosCount = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    $asociacionesCount = $pdo->query("SELECT COUNT(*) FROM proveedor_productos")->fetchColumn();
    
    echo "📊 Resumen:<br>";
    echo "• Proveedores: $proveedorCount<br>";
    echo "• Productos: $productosCount<br>";
    echo "• Asociaciones: $asociacionesCount<br><br>";
    
    // 7. Test del endpoint
    echo "<h2>Paso 7: Probando endpoint...</h2>";
    $testData = $pdo->query("
        SELECT 
            p.id_proveedor, p.nombre as proveedor_nombre, p.vendedor,
            prod.id_producto, prod.nombre as producto_nombre, prod.unidad, prod.categoria
        FROM proveedores p
        LEFT JOIN proveedor_productos pp ON p.id_proveedor = pp.id_proveedor
        LEFT JOIN productos prod ON pp.id_producto = prod.id_producto
        WHERE p.nombre = 'HIPER LIMPIO'
        ORDER BY prod.nombre
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📝 Ejemplo de datos del endpoint:<br>";
    foreach ($testData as $row) {
        echo "• {$row['proveedor_nombre']} ({$row['vendedor']}) -> {$row['producto_nombre']}<br>";
    }
    
    echo "<br><h1 style='color: green;'>✅ CONFIGURACIÓN COMPLETA</h1>";
    echo "<p><a href='/'>← Ir a la aplicación</a></p>";
    echo "<p><a href='/proveedores-con-productos'>← Ver API endpoint</a></p>";
    
} catch (Exception $e) {
    echo "<h1 style='color: red;'>❌ ERROR</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
