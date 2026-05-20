<?php
require_once 'conexion.php';
// Actualiza todos los pedidos sin estado o con estado vacío a 'pendiente_verificacion'
$conn->query("UPDATE pedidos SET estado = 'pendiente_verificacion' WHERE estado = '' OR estado IS NULL");
echo 'Pedidos actualizados a pendiente_verificacion';
