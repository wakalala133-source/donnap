<?php
session_start();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: menu.php");
    exit;
}

$id = (int)$_GET['id'];
require_once 'conexion.php';

$stmt = $conn->prepare("SELECT id, nombre, descripcion, precio, precio_grande, precio_pequena, imagen_url, stock FROM productos WHERE id = ? AND estado = 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: menu.php");
    exit;
}

$producto = $result->fetch_assoc();
$stock = intval($producto['stock']);
$stmt->close();

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$cantidadActual = isset($_SESSION['carrito'][$id]) ? $_SESSION['carrito'][$id]['cantidad'] : 0;

// Verificar que no exceda el stock disponible
if ($cantidadActual >= $stock) {
    $_SESSION['error_stock'] = "No puedes agregar más de este producto. Stock disponible: " . $stock;
    header("Location: menu.php");
    exit;
}

if (isset($_SESSION['carrito'][$id])) {
    $_SESSION['carrito'][$id]['cantidad']++;
} else {
    $_SESSION['carrito'][$id] = [
        'id'            => $producto['id'],
        'nombre'        => $producto['nombre'],
        'descripcion'   => $producto['descripcion'] ?? '',
        'precio'        => floatval($producto['precio']),
        'precio_grande' => $producto['precio_grande'],
        'precio_pequena'=> $producto['precio_pequena'],
        'imagen'        => $producto['imagen_url'] ?? '',
        'cantidad'      => 1,
        'producto_id'   => $producto['id']
    ];
}

header("Location: carrito.php");
exit;
