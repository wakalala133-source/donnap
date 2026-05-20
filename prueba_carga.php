<?php
/**
 * Prueba simple de carga
 */
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['imagen']['tmp_name'])) {
    $uploadDir = __DIR__ . '/uploads/comprobantes';
    
    // Crear directorio si no existe
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    @chmod($uploadDir, 0777);
    
    $fileInfo = pathinfo($_FILES['imagen']['name']);
    $fileExt = strtolower($fileInfo['extension'] ?? 'jpg');
    $fileName = 'test_' . time() . '.' . $fileExt;
    $target = $uploadDir . '/' . $fileName;
    
    // Método 1: file_put_contents
    $fileContent = @file_get_contents($_FILES['imagen']['tmp_name']);
    if ($fileContent !== false && @file_put_contents($target, $fileContent)) {
        @chmod($target, 0644);
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px;'>";
        echo "<h2>✅ Archivo guardado correctamente</h2>";
        echo "<p><strong>Nombre:</strong> " . htmlspecialchars($fileName) . "</p>";
        echo "<p><strong>Ruta:</strong> uploads/comprobantes/" . htmlspecialchars($fileName) . "</p>";
        echo "<p><strong>Tamaño:</strong> " . filesize($target) . " bytes</p>";
        echo "<img src='uploads/comprobantes/" . htmlspecialchars($fileName) . "' style='max-width: 300px; margin-top: 20px; border: 2px solid #28a745; border-radius: 5px;'>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px;'>";
        echo "<h2>❌ Error al guardar</h2>";
        echo "<p>No se pudo guardar el archivo.</p>";
        echo "</div>";
    }
} else {
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Prueba de Carga - Donna Pica's</title>
    <style>
        body { font-family: Arial; margin: 40px; background: #f5f5f0; }
        .container { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h1 { color: #5D4037; margin-bottom: 20px; }
        form { margin-top: 20px; }
        input[type="file"] { padding: 10px; margin: 10px 0; width: 100%; }
        button { padding: 10px 20px; background: #2E7D32; color: white; border: none; cursor: pointer; border-radius: 5px; font-weight: bold; }
        button:hover { background: #1b5e20; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🖼️ Prueba de Carga de Imagen</h1>
        <p>Prueba el sistema de carga de comprobantes aquí</p>
        
        <form method="POST" enctype="multipart/form-data">
            <label><strong>Selecciona una imagen:</strong></label>
            <input type="file" name="imagen" accept="image/*" required>
            <button type="submit">Probar Carga</button>
        </form>
        
        <div class="info">
            <strong>ℹ️ Información:</strong>
            <ul>
                <li>Acepta cualquier formato de imagen</li>
                <li>Máximo 10MB</li>
                <li>Se guardará en: uploads/comprobantes/</li>
            </ul>
        </div>
        
        <p style="text-align: center; margin-top: 30px;">
            <a href="procesar_pedido.php" style="color: #2E7D32; text-decoration: none; font-weight: bold;">← Volver a procesar pedido</a>
        </p>
    </div>
</body>
</html>
<?php } ?>
