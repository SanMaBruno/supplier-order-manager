<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=UTF-8');

try {
    $pdo = db_pdo();
    echo "<h2>🏢 Creando Proveedores - Sistema de Gestión</h2>";
    echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px;'>";

    // Lista completa de proveedores solicitados
    $proveedores = [
        'HIPER LIMPIO',
        'COLUN',
        'ORDENES',
        'PASOB',
        'VANNI',
        'HOLZAPFEL',
        'BIDFOOD',
        'SOPROLE',
        'NESTLE',
        'COCA COLA',
        'GOURMET SELECT',
        'HUERTO KRAHMER',
        'BARRY CALLEBAUT',
        'AGROSUPER',
        'SOC AGRICOLA COMERCIAL Y DE SERVICIOS ANDES SPA',
        'DISTRIBUIDORA COLIUMO LTDA',
        'EL REGRESO',
        'CONSORCIO IND DE ALIMENTOS S.A',
        'ARRECIFES AUSTRALES SPA',
        'DIMAK',
        'INDUSTRIAS NEUCHATEL S.A'
    ];

    echo "<h3>📋 Lista de proveedores a crear (" . count($proveedores) . " proveedores):</h3>";
    echo "<ul>";
    foreach ($proveedores as $proveedor) {
        echo "<li><strong>$proveedor</strong></li>";
    }
    echo "</ul>";

    // Verificar proveedores existentes
    echo "<h3>🔍 Verificando proveedores existentes...</h3>";
    $stmt = $pdo->query("SELECT id, nombre FROM proveedores ORDER BY nombre");
    $existentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($existentes) > 0) {
        echo "<p><strong>Proveedores existentes en la base de datos:</strong></p>";
        echo "<ul>";
        foreach ($existentes as $proveedor) {
            echo "<li>ID: {$proveedor['id']} - {$proveedor['nombre']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No hay proveedores existentes en la base de datos.</p>";
    }

    // Insertar nuevos proveedores
    echo "<h3>✨ Insertando nuevos proveedores...</h3>";
    
    $stmt = $pdo->prepare("INSERT INTO proveedores (nombre, encargado, telefono, email, direccion) VALUES (?, ?, ?, ?, ?)");
    
    $insertados = 0;
    $duplicados = 0;
    
    foreach ($proveedores as $nombre_proveedor) {
        // Verificar si ya existe
        $check_stmt = $pdo->prepare("SELECT id FROM proveedores WHERE nombre = ?");
        $check_stmt->execute([$nombre_proveedor]);
        
        if ($check_stmt->fetch()) {
            echo "<p style='color: orange;'>⚠️  Proveedor ya existe: <strong>$nombre_proveedor</strong></p>";
            $duplicados++;
        } else {
            // Insertar nuevo proveedor con datos por defecto
            $encargado = "Encargado " . explode(' ', $nombre_proveedor)[0];
            $telefono = "+56 9 " . rand(1000, 9999) . " " . rand(1000, 9999);
            $email = strtolower(str_replace([' ', '&', 'Y'], ['', 'y', 'y'], $nombre_proveedor)) . "@empresa.com";
            $email = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $email);
            $direccion = "Dirección " . $nombre_proveedor;
            
            if ($stmt->execute([$nombre_proveedor, $encargado, $telefono, $email, $direccion])) {
                $nuevo_id = $pdo->lastInsertId();
                echo "<p style='color: green;'>✅ Creado: <strong>$nombre_proveedor</strong> (ID: $nuevo_id)</p>";
                $insertados++;
            } else {
                echo "<p style='color: red;'>❌ Error al crear: <strong>$nombre_proveedor</strong></p>";
            }
        }
    }

    echo "<h3>📊 Resumen de la operación:</h3>";
    echo "<ul>";
    echo "<li><strong style='color: green;'>Proveedores insertados:</strong> $insertados</li>";
    echo "<li><strong style='color: orange;'>Proveedores duplicados (ya existían):</strong> $duplicados</li>";
    echo "<li><strong>Total procesados:</strong> " . count($proveedores) . "</li>";
    echo "</ul>";

    // Mostrar estado final
    echo "<h3>📋 Estado final de la base de datos:</h3>";
    $stmt = $pdo->query("SELECT id, nombre, encargado FROM proveedores ORDER BY nombre");
    $todos_proveedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Total de proveedores en la base de datos: " . count($todos_proveedores) . "</strong></p>";
    echo "<table style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    echo "<tr style='background: #e9ecef;'>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>ID</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Nombre</th>";
    echo "<th style='border: 1px solid #ddd; padding: 8px; text-align: left;'>Encargado</th>";
    echo "</tr>";
    
    foreach ($todos_proveedores as $proveedor) {
        echo "<tr>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$proveedor['id']}</td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'><strong>{$proveedor['nombre']}</strong></td>";
        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$proveedor['encargado']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "</div>";
    echo "<br><p><a href='index.html' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔙 Volver al Sistema Principal</a></p>";

} catch (PDOException $e) {
    echo "<div style='color: red; padding: 20px; background: #ffe6e6; border-radius: 8px;'>";
    echo "<h3>❌ Error de conexión a la base de datos:</h3>";
    echo "<p><strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Código:</strong> " . $e->getCode() . "</p>";
    echo "</div>";
    echo "<br><p><a href='index.html' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔙 Volver al Sistema Principal</a></p>";
}
?>
