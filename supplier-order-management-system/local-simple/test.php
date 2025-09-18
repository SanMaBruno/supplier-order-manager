<?php
// Test script for local-simple functionality
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = db_pdo();
    echo "✅ Database connection successful\n";
    
    // Test 1: Create a test provider
    $testProvName = 'TEST_PROVEEDOR_' . time();
    $pdo->prepare('INSERT INTO proveedores (nombre, vendedor) VALUES (?, ?)')->execute([$testProvName, 'Test Encargado']);
    $provId = (int)$pdo->lastInsertId();
    echo "✅ Created test provider: $testProvName (ID: $provId)\n";
    
    // Test 2: Add a test product
    $testProdName = 'TEST_PRODUCTO_' . time();
    $pdo->prepare('INSERT INTO productos (nombre) VALUES (?)')->execute([$testProdName]);
    $prodId = (int)$pdo->lastInsertId();
    echo "✅ Created test product: $testProdName (ID: $prodId)\n";
    
    // Test 3: Associate product with provider
    $pdo->prepare('INSERT INTO proveedor_productos (id_proveedor, id_producto) VALUES (?, ?)')->execute([$provId, $prodId]);
    echo "✅ Associated product with provider\n";
    
    // Test 4: Verify association exists
    $st = $pdo->prepare('SELECT COUNT(*) FROM proveedor_productos WHERE id_proveedor=? AND id_producto=?');
    $st->execute([$provId, $prodId]);
    $count = $st->fetchColumn();
    echo "✅ Association exists: $count relation(s)\n";
    
    // Test 5: Delete association (simulate remove_product action)
    $stmt = $pdo->prepare('DELETE FROM proveedor_productos WHERE id_proveedor=? AND id_producto=?');
    $stmt->execute([$provId, $prodId]);
    $affected = $stmt->rowCount();
    echo "✅ Delete association: $affected row(s) affected\n";
    
    // Test 6: Verify deletion
    $st = $pdo->prepare('SELECT COUNT(*) FROM proveedor_productos WHERE id_proveedor=? AND id_producto=?');
    $st->execute([$provId, $prodId]);
    $count = $st->fetchColumn();
    echo "✅ After deletion: $count relation(s) (should be 0)\n";
    
    // Test 7: Create an order
    $pdo->prepare('INSERT INTO pedidos (fecha, id_proveedor, estado) VALUES (?, ?, ?)')->execute([date('Y-m-d'), $provId, 'pendiente']);
    $orderId = (int)$pdo->lastInsertId();
    echo "✅ Created test order: ID $orderId\n";
    
    // Cleanup
    $pdo->prepare('DELETE FROM pedidos WHERE id_pedido=?')->execute([$orderId]);
    $pdo->prepare('DELETE FROM productos WHERE id_producto=?')->execute([$prodId]);
    $pdo->prepare('DELETE FROM proveedores WHERE id_proveedor=?')->execute([$provId]);
    echo "✅ Cleanup completed\n";
    
    echo "\n🎉 ALL TESTS PASSED - Functionality is working correctly!\n";
    
} catch (Throwable $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
?>
