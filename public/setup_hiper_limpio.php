<?php
require_once '../config/database.php';

try {
    $pdo = db_pdo();
    
    echo "<h1>Configurando HIPER LIMPIO con productos exactos</h1>";
    
    // Leer y ejecutar el script SQL
    $sql = file_get_contents('../scripts/hiper_limpio_exact.sql');
    $statements = explode(';', $sql);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "<p>✅ Datos actualizados correctamente</p>";
    
    // Verificar resultados
    $proveedor = $pdo->query("SELECT * FROM proveedores WHERE nombre = 'HIPER LIMPIO'")->fetch(PDO::FETCH_ASSOC);
    echo "<h2>Proveedor creado:</h2>";
    echo "<p><strong>{$proveedor['nombre']}</strong> - Encargado: {$proveedor['vendedor']}</p>";
    
    $productos = $pdo->query("SELECT COUNT(*) as total FROM productos")->fetch(PDO::FETCH_ASSOC);
    echo "<h2>Productos asociados:</h2>";
    echo "<p>Total: {$productos['total']} productos</p>";
    
    $listaProductos = $pdo->query("SELECT nombre FROM productos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    echo "<ul>";
    foreach ($listaProductos as $producto) {
        echo "<li>{$producto['nombre']}</li>";
    }
    echo "</ul>";
    
    echo "<hr>";
    echo "<a href='/'>← Volver a la aplicación</a>";
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
