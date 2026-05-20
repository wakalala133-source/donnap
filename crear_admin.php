<?php
// crear_admin.php - ⚠️ ELIMINAR DESPUÉS DE USAR
require_once 'conexion.php';

// 🔒 CAMBIA ESTOS DATOS POR LOS TUYOS
$usuario = "admin";
$password = "TuContraseñaSegura123!";
$nombre = "Administrador Doña Pica's";

if(crearAdmin($usuario, $password, $nombre)) {
    echo "<h1>✅ Admin creado correctamente</h1>";
    echo "<p><strong>Usuario:</strong> $usuario</p>";
    echo "<p><strong>Contraseña:</strong> $password</p>";
    echo "<p style='color:red; font-weight:bold;'>⚠️ ELIMINA ESTE ARCHIVO AHORA</p>";
} else {
    echo "<h1>❌ Error: El usuario ya existe o hubo un problema</h1>";
}
?>