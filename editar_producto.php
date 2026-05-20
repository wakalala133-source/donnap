<?php
session_start();
require_once 'conexion.php';

if (!esAdmin()) {
    header('Location: admin_login.php');
    exit;
}

$id = $_GET['id'] ?? 0;
$producto = $conn->query("SELECT * FROM productos WHERE id = $id")->fetch_assoc();

if (!$producto) {
    header('Location: admin_dashboard.php');
    exit;
}

$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = $_POST['precio'];
    $categoria_id = intval($_POST['categoria_id']);
    $stock = intval($_POST['stock'] ?? 0);
    
    $stmt = $conn->prepare("UPDATE productos SET nombre=?, descripcion=?, precio=?, categoria_id=?, stock=? WHERE id=?");
    $stmt->bind_param("ssdiii", $nombre, $descripcion, $precio, $categoria_id, $stock, $id);
    
    if ($stmt->execute()) {
        header('Location: admin_dashboard.php?editado=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            background: #667eea;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6c757d;
            text-decoration: none;
            display: inline-block;
        }
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-edit"></i> Editar Producto</h2>
        
        <form method="POST">
            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($producto['nombre']) ?>" required>
            </div>
            
            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" rows="4" required><?= htmlspecialchars($producto['descripcion']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Precio</label>
                <input type="number" name="precio" value="<?= $producto['precio'] ?>" step="100" required>
            </div>
            
            <div class="form-group">
                <label>Categoría</label>
                <select name="categoria_id" required>
                    <?php while ($cat = $categorias->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $producto['categoria_id'] ? 'selected' : '' ?>>
                            <?= $cat['nombre'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Stock</label>
                <input type="number" name="stock" value="<?= intval($producto['stock']) ?>" min="0" required>
            </div>
            
            <div class="actions">
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Guardar cambios
                </button>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</body>
</html>