<?php
session_start();
require_once 'conexion.php';

$mensaje = '';
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $email     = trim($_POST['email']  ?? '');
    $grado     = trim($_POST['grado']  ?? '');
    $genero    = trim($_POST['genero'] ?? '');
    $password  = $_POST['password']   ?? '';

    // Validaciones básicas
    if (empty($nombre))   $errores[] = "El nombre es obligatorio.";
    if (empty($email))    $errores[] = "El correo es obligatorio.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = "Correo inválido.";
    if (empty($grado))    $errores[] = "Selecciona un grado.";
    if (empty($genero))   $errores[] = "Selecciona un género.";
    if (strlen($password) < 6) $errores[] = "La contraseña debe tener al menos 6 caracteres.";

    if (empty($errores)) {
        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errores[] = "Este correo ya está registrado.";
        }
        $stmt->close();

        if (empty($errores)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $qrCode = bin2hex(random_bytes(16));
            $ocupacion = $grado === 'Padre de familia' ? 'Padre de familia' : '';

            $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, grado, genero, ocupacion, rol, password, qr_code) VALUES (?, ?, ?, ?, ?, 'user', ?, ?)");
            $stmt->bind_param("sssssss", $nombre, $email, $grado, $genero, $ocupacion, $hash, $qrCode);

            if ($stmt->execute()) {
                $_SESSION['mensaje_exito'] = "¡Cuenta creada! Ahora inicia sesión.";
                $_SESSION['nuevo_qr_code'] = $qrCode;
                header("Location: login.php");
                exit();
            } else {
                $errores[] = "Error al guardar: " . $conn->error;
            }
            $stmt->close();
        }
    }

    if (!empty($errores)) {
        $mensaje = '<div style="color:red;">' . implode('<br>', $errores) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Doña Pica's</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: Arial, sans-serif; background: linear-gradient(135deg, rgba(102, 83, 76, 0.85), rgba(78, 60, 54, 0.85)), url('https://i.pinimg.com/originals/60/c2/6b/60c26b1bf33f188ed0fa92605ff2cfac.gif'); background-size: cover; background-position: center; background-attachment: fixed; color: #3f3f3f; }
        .auth-card { width: min(460px, 95vw); background: #fff; border-radius: 16px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); padding: 30px 26px 26px; }
        .auth-badge { width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(150deg, #2E7D32, #1b5e20); color: #fff; display:grid; place-items:center; margin:-42px auto 12px; font-size:1.4rem; font-weight:800; }
        .auth-title h1{margin:0;font-size:2rem;color:#1e1e1e;} .auth-title p{margin:6px 0 12px;opacity:.78;}
        .form-group{margin-bottom:14px;} label{display:block;margin-bottom:5px;font-weight:600;color:#66534c;} input, select{width:100%;padding:10px 12px;border:1px solid #D7CCC8;border-radius:8px;font-size:.95rem;}
        .btn-submit{width:100%;padding:11px 0;border:0;border-radius:8px;background:#2E7D32;color:#fff;font-size:1.03rem;font-weight:800;cursor:pointer;margin-top:6px;}
        .info-box{margin-top:14px;padding:9px 12px;background:#fff8e1;border:1px solid #FFB300;border-radius:8px;color:#66534c;font-size:.9rem;}
        .msg-error{color:#e53935;margin-bottom:12px;text-align:center;font-weight:600;}
        .btn-inicio{display:inline-block;width:100%;text-align:center;padding:10px 0;margin-top:16px;border-radius:8px;background:#8D6E63;color:white;text-decoration:none;font-weight:700;font-size:.95rem;border:none;cursor:pointer;}
        .btn-inicio:hover{background:#6d4c41;} .btn-inicio i{margin-right:6px;}
    </style>
</head>
<body>
<div class="auth-card">
    <div class="auth-badge">DP</div>
    <div class="auth-title"><h1>¡Únete a Doña Pica's!</h1><p>Crea tu cuenta y disfruta del menú escolar</p></div>

    <?php if ($mensaje): ?><div class="msg-error"><?php echo $mensaje; ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group"><label for="nombre">Nombre completo</label><input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($nombre ?? '') ?>" required></div>
        <div class="form-group"><label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required></div>
        <div class="form-group"><label for="grado">Grado que cursas</label>
            <select id="grado" name="grado" required>
                <option value="">Selecciona tu grado/Ocupación</option>
                <option value="Docentes/Administrativos" <?= ($grado??'')==='Docentes/Administrativos'?'selected':'' ?>>Docentes/Administrativos</option>
                <option value="prejardin" <?= ($grado??'')==='prejardin'?'selected':'' ?>>Prejardín</option>
                <option value="transición" <?= ($grado??'')==='transición'?'selected':'' ?>>Transición</option>
                <option value="1" <?= ($grado??'')==='1'?'selected':'' ?>>1°</option>
                <option value="2" <?= ($grado??'')==='2'?'selected':'' ?>>2°</option>
                <option value="3" <?= ($grado??'')==='3'?'selected':'' ?>>3°</option>
                <option value="4" <?= ($grado??'')==='4'?'selected':'' ?>>4°</option>
                <option value="5" <?= ($grado??'')==='5'?'selected':'' ?>>5°</option>
                <option value="6" <?= ($grado??'')==='6'?'selected':'' ?>>6°</option>
                <option value="7" <?= ($grado??'')==='7'?'selected':'' ?>>7°</option>
                <option value="8" <?= ($grado??'')==='8'?'selected':'' ?>>8°</option>
                <option value="9" <?= ($grado??'')==='9'?'selected':'' ?>>9°</option>
                <option value="10" <?= ($grado??'')==='10'?'selected':'' ?>>10°</option>
                <option value="11" <?= ($grado??'')==='11'?'selected':'' ?>>11°</option>
                <option value="Padre de familia" <?= ($grado??'')==='Padre de familia'?'selected':'' ?>>Padre de familia</option>
            </select>
        </div>

        <div class="form-group"><label for="genero">Género</label>
            <select id="genero" name="genero" required>
                <option value="">Selecciona tu género</option>
                <option value="Masculino" <?= ($genero??'')==='Masculino'?'selected':'' ?>>Masculino</option>
                <option value="Femenino" <?= ($genero??'')==='Femenino'?'selected':'' ?>>Femenino</option>
                <option value="Otro" <?= ($genero??'')==='Otro'?'selected':'' ?>>Otro</option>
                <option value="PrefieroNoDecir" <?= ($genero??'')==='PrefieroNoDecir'?'selected':'' ?>>Prefiero no decir</option>
            </select>
        </div>
        <div class="form-group"><label for="password">Contraseña</label><input type="password" id="password" name="password" required></div>
        <button type="submit" class="btn-submit"><i class="fas fa-user-plus"></i> Crear mi cuenta</button>
    </form>

    <div class="info-box">¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></div>

    <a href="index.php" class="btn-inicio"><i class="fas fa-home"></i> Ir a Inicio</a>
</div>
</body>
</html>