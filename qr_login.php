<?php
session_start();
require_once 'conexion.php';

$token = trim($_GET['token'] ?? '');
if ($token === '') {
    http_response_code(400);
    echo 'Token QR faltante.';
    exit;
}

$stmt = $conn->prepare('SELECT id, nombre FROM usuarios WHERE qr_code = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    echo 'Error de consulta.';
    exit;
}
$stmt->bind_param('s', $token);
$stmt->execute();
$stmt->bind_result($id, $nombre);

if ($stmt->fetch()) {
    $_SESSION['user_id'] = $id;
    $_SESSION['usuario_id'] = $id;
    $_SESSION['nombre'] = $nombre;
    $_SESSION['email'] = null;
    $_SESSION['rol'] = 'user';
    $stmt->close();
    header('Location: menu.php');
    exit;
}

$stmt->close();
http_response_code(404);
echo 'Código QR inválido o usuario no encontrado.';
