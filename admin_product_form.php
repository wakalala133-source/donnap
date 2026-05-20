<?php
session_start();
require_once 'conexion.php';
requireAdmin();

$mensaje = '';

// Obtener categorías para select
$catRes = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre");
$categorias = [];
while ($cat = $catRes->fetch_assoc()) {
    $categorias[] = $cat;
}

// Cargar producto si es edición
$producto = [ 'id' => '', 'categoria_id' => '', 'nombre' => '', 'descripcion' => '', 'precio' => '', 'precio_grande' => '', 'precio_pequena' => '', 'imagen_url' => '', 'estado' => 1, 'stock' => 15 ];

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT id, categoria_id, nombre, descripcion, precio, precio_grande, precio_pequena, imagen_url, estado, stock FROM productos WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if ($resultado && $resultado->num_rows === 1) {
        $producto = $resultado->fetch_assoc();
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $categoria_id = intval($_POST['categoria_id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $precio_grande = $_POST['precio_grande'] !== '' ? floatval($_POST['precio_grande']) : null;
    $precio_pequena = $_POST['precio_pequena'] !== '' ? floatval($_POST['precio_pequena']) : null;
    $imagen_url = trim($_POST['imagen_url'] ?? '');
    $estado = isset($_POST['estado']) ? intval($_POST['estado']) : 1;
    $stock = intval($_POST['stock'] ?? 15);

    if ($nombre === '' || $precio <= 0) {
        $mensaje = 'Nombre y precio son obligatorios y válidos.';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE productos SET categoria_id = ?, nombre = ?, descripcion = ?, precio = ?, precio_grande = ?, precio_pequena = ?, imagen_url = ?, estado = ?, stock = ? WHERE id = ?");
            $stmt->bind_param('issdddsiii', $categoria_id, $nombre, $descripcion, $precio, $precio_grande, $precio_pequena, $imagen_url, $estado, $stock, $id);
            $resultado = $stmt->execute();
            $stmt->close();
            if ($resultado) {
                header('Location: admin_dashboard.php');
                exit();
            } else {
                $mensaje = 'Error actualizando producto: ' . $conn->error;
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO productos (categoria_id, nombre, descripcion, precio, precio_grande, precio_pequena, imagen_url, estado, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('issdddsii', $categoria_id, $nombre, $descripcion, $precio, $precio_grande, $precio_pequena, $imagen_url, $estado, $stock);
            $resultado = $stmt->execute();
            $stmt->close();
            if ($resultado) {
                header('Location: admin_dashboard.php');
                exit();
            } else {
                $mensaje = 'Error creando producto: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $producto['id'] ? 'Editar' : 'Crear'; ?> Producto</title>
    <link rel="stylesheet" href="menu.css">
    <style>
        body { font-family: Arial, sans-serif; background: linear-gradient(rgba(255,255,255,0.7), rgba(255,255,255,0.7)), url('https://i.pinimg.com/originals/42/da/4d/42da4d9f286a664d49f955265d75a77e.gif'); background-size: cover; background-position: center; background-attachment: fixed; margin: 0; }
        .form-box { max-width: 700px; margin: 30px auto; background: rgba(255,255,255,0.96); border-radius: 10px; padding: 20px; box-shadow: 0 4px 18px rgba(0,0,0,0.08); }
        .form-box h1 { margin-bottom: 16px; }
        .form-group { margin-bottom: 14px; }
        .form-group label { font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 6px; }
        .btn { padding: 10px 14px; border-radius: 6px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; }
        .btn-success { background: #4caf50; color: white; }
        .btn-secondary { background: #607d8b; color: white; }
    </style>
</head>
<body>
    <div class="form-box">
        <h1><?php echo $producto['id'] ? 'Editar' : 'Crear'; ?> Producto</h1>

        <?php if ($mensaje): ?>
            <p style="color:red; font-weight:600;"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($producto['id']); ?>">

            <div class="form-group">
                <label>Categoría</label>
                <select name="categoria_id" required>
                    <option value="0">Sin categoría</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $producto['categoria_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
            </div>

            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" rows="3"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Precio</label>
                <input type="number" name="precio" value="<?php echo htmlspecialchars($producto['precio']); ?>" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Precio Grande (opcional)</label>
                <input type="number" name="precio_grande" value="<?php echo htmlspecialchars($producto['precio_grande']); ?>" step="0.01">
            </div>

            <div class="form-group">
                <label>Precio Pequeña (opcional)</label>
                <input type="number" name="precio_pequena" value="<?php echo htmlspecialchars($producto['precio_pequena']); ?>" step="0.01">
            </div>

            <div class="form-group">
                <label>URL de imagen (opcional)</label>
                <input type="text" name="imagen_url" value="<?php echo htmlspecialchars($producto['imagen_url']); ?>">
            </div>

            <div class="form-group">
                <label>Estado</label>
                <select name="estado">
                    <option value="1" <?php echo $producto['id'] && $producto['estado'] == 1 ? 'selected' : ''; ?>>Activo</option>
                    <option value="0" <?php echo $producto['id'] && $producto['estado'] == 0 ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>

            <div class="form-group">
                <label>Stock (cantidad disponible)</label>
                <input type="number" name="stock" value="<?php echo htmlspecialchars($producto['stock']); ?>" min="0" required>
            </div>

            <button class="btn btn-success"><?php echo $producto['id'] ? 'Actualizar' : 'Crear'; ?></button>
            <a href="admin_dashboard.php" class="btn btn-secondary" style="margin-left:10px;">Volver</a>
        </form>
    </div>
</body>
</html>