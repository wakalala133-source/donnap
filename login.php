<?php
session_start();
require_once 'conexion.php';

$registro_qr = null;
$registro_qr_url = null;
if (isset($_SESSION['nuevo_qr_code'])) {
    $registro_qr = $_SESSION['nuevo_qr_code'];
    unset($_SESSION['nuevo_qr_code']);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    $registro_qr_url = $scheme . '://' . $host . $path . '/qr_login.php?token=' . urlencode($registro_qr);
}

$mensaje = '';
if (isset($_SESSION['mensaje_exito'])) {
    $mensaje = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}

// Configuración de Google OAuth 2.0
// Para habilitar Google login:
// 1. Ve a https://console.cloud.google.com/
// 2. Crea un proyecto o selecciona uno existente
// 3. Habilita la API de Google+ o Google People API
// 4. Configura OAuth consent screen
// 5. Crea credenciales OAuth 2.0 (Client ID y Client Secret)
// 6. Agrega http://localhost/sena/login.php como Redirect URI autorizada
// 7. Reemplaza los valores abajo con tus credenciales reales
$googleClientId     = 'TU_CLIENT_ID_DE_GOOGLE_APPS';
$googleClientSecret = 'TU_CLIENT_SECRET_DE_GOOGLE_APPS';
$googleRedirectUri  = 'http://localhost/sena/login.php';
$googleScope        = 'openid email profile';

function google_build_auth_url($clientId, $redirectUri, $scope, $state) {
    $params = http_build_query([
        'response_type' => 'code',
        'client_id'     => $clientId,
        'redirect_uri'  => $redirectUri,
        'scope'         => $scope,
        'state'         => $state,
        'access_type'   => 'offline',
        'prompt'        => 'consent',
    ]);
    return "https://accounts.google.com/o/oauth2/v2/auth?$params";
}

function google_http_post($url, $data) {
    $options = [
        'http' => [
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data),
            'timeout' => 15,
        ],
    ];
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    return $result === false ? null : $result;
}

// 1) Flujo Google para usuarios (Estudiante)
if (isset($_GET['provider']) && $_GET['provider'] === 'google_user') {
    if ($googleClientId === 'TU_CLIENT_ID_DE_GOOGLE_APPS' || $googleClientSecret === 'TU_CLIENT_SECRET_DE_GOOGLE_APPS') {
        $mensaje = 'Configure Google OAuth en login.php con CLIENT_ID y CLIENT_SECRET reales y asegure  Redirect URI = http://localhost/sena/login.php';
    } else {
        $state = 'user_' . bin2hex(random_bytes(12));
        $_SESSION['oauth2state'] = $state;
        $url = google_build_auth_url($googleClientId, $googleRedirectUri, $googleScope, $state);
        header('Location: ' . $url);
        exit();
    }
}

// 2) Callback de Google
if (isset($_GET['code']) && isset($_GET['state'])) {
    if (!isset($_SESSION['oauth2state']) || $_GET['state'] !== $_SESSION['oauth2state']) {
        $mensaje = 'Error de seguridad: estado inválido.';
    } else {
        $tokenResponse = google_http_post('https://oauth2.googleapis.com/token', [
            'code'          => $_GET['code'],
            'client_id'     => $googleClientId,
            'client_secret' => $googleClientSecret,
            'redirect_uri'  => $googleRedirectUri,
            'grant_type'    => 'authorization_code',
        ]);

        if (!$tokenResponse) {
            $mensaje = 'No se pudo obtener token de Google.';
        } else {
            $tokenData = json_decode($tokenResponse, true);
            if (!isset($tokenData['access_token'])) {
                $mensaje = 'Token inválido: ' . htmlspecialchars($tokenResponse);
            } else {
                $accessToken = $tokenData['access_token'];
                $userinfoJson = file_get_contents('https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . urlencode($accessToken));

                if (!$userinfoJson) {
                    $mensaje = 'No se pudo obtener datos de usuario de Google.';
                } else {
                    $userInfo = json_decode($userinfoJson, true);
                    $googleEmail = $userInfo['email'] ?? null;
                    $googleName  = $userInfo['name'] ?? ($userInfo['given_name'] ?? 'Usuario Google');

                    if (!$googleEmail) {
                        $mensaje = 'Google no devolvió email.';
                    } else {
                        // Registrar/actualizar en tabla usuarios
                        $stmt = $conn->prepare('SELECT id, nombre, qr_code, grado FROM usuarios WHERE email = ?');
                        $stmt->bind_param('s', $googleEmail);
                        $stmt->execute();
                        $stmt->bind_result($usuarioId, $usuarioNombre, $usuarioQr, $usuarioGrado);

                        if ($stmt->fetch()) {
                            $usuarioNombre = $usuarioNombre ?: $googleName;
                            $stmt->close();

                            if (empty($usuarioQr)) {
                                $nuevoQr = bin2hex(random_bytes(16));
                                $upd = $conn->prepare('UPDATE usuarios SET qr_code = ? WHERE id = ?');
                                $upd->bind_param('si', $nuevoQr, $usuarioId);
                                $upd->execute();
                                $upd->close();
                            }
                        } else {
                            $stmt->close();
                            $hashFake = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                            $grado = 'No especificado';
                            $genero = 'No especificado';
                            $rol = 'user';
                            $qrCode = bin2hex(random_bytes(16));

                            $stmt = $conn->prepare('INSERT INTO usuarios (nombre, email, grado, genero, rol, password, qr_code) VALUES (?, ?, ?, ?, ?, ?, ?)');
                            $stmt->bind_param('sssssss', $googleName, $googleEmail, $grado, $genero, $rol, $hashFake, $qrCode);
                            $stmt->execute();
                            $usuarioId = $conn->insert_id;
                            $usuarioNombre = $googleName;
                            $stmt->close();
                        }

                        $_SESSION['user_id']    = $usuarioId;
                        $_SESSION['usuario_id'] = $usuarioId;
                        $_SESSION['nombre']     = $usuarioNombre;
                        $_SESSION['email']      = $googleEmail;
                        $_SESSION['rol']        = 'user';
                        $_SESSION['grado']      = $usuarioGrado ?? 'No especificado';

                        $redirect = ($usuarioGrado === 'Padre de familia') ? 'parent_form.php' : 'menu.php';
                        header('Location: ' . $redirect);
                        exit();
                    }
                }
            }
        }
    }
}

// 3) Manejo del login con formulario para admin (usuario admin/admin123), y opcional usuario local
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role     = $_POST['role'] ?? 'admin';
    $qr_code  = trim($_POST['qr_code'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($role === 'user' && $qr_code !== '') {
        $stmt = $conn->prepare('SELECT id, nombre, email, grado FROM usuarios WHERE qr_code = ?');
        $stmt->bind_param('s', $qr_code);
        $stmt->execute();
        $stmt->bind_result($id, $nombre, $emailEncontrado, $gradoEncontrado);

        if ($stmt->fetch()) {
            $_SESSION['user_id'] = $id;
            $_SESSION['usuario_id'] = $id;
            $_SESSION['nombre'] = $nombre;
            $_SESSION['email'] = $emailEncontrado;
            $_SESSION['rol'] = 'user';
            $_SESSION['grado'] = $gradoEncontrado;
            $stmt->close();
            $redirect = ($gradoEncontrado === 'Padre de familia') ? 'parent_form.php' : 'menu.php';
            header('Location: ' . $redirect);
            exit();
        }

        $stmt->close();
        $mensaje = 'Código QR inválido o no registrado.';
    } else {
        if (empty($email) || empty($password)) {
            $mensaje = 'Completa todos los campos.';
        } else {
            if ($role === 'admin') {
                if ($email === 'admin' && $password === 'admin123') {
                    $_SESSION['user_id'] = 1;
                    $_SESSION['usuario_id'] = 1;
                    $_SESSION['nombre'] = 'Administrador';
                    $_SESSION['email'] = 'admin@local';
                    $_SESSION['rol'] = 'admin';
                    header('Location: admin_dashboard.php');
                    exit();
                }

                $stmt = $conn->prepare('SELECT id, nombre_completo, password FROM administradores WHERE usuario = ?');
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $stmt->bind_result($adminId, $adminName, $adminHash);

                if ($stmt->fetch() && password_verify($password, $adminHash)) {
                    $_SESSION['user_id'] = $adminId;
                    $_SESSION['usuario_id'] = $adminId;
                    $_SESSION['nombre'] = $adminName;
                    $_SESSION['email'] = $email;
                    $_SESSION['rol'] = 'admin';
                    $stmt->close();
                    header('Location: admin_dashboard.php');
                    exit();
                }
                $stmt->close();
                $mensaje = 'Credenciales de administrador incorrectas.';
            } else {
                $stmt = $conn->prepare('SELECT id, nombre, password, grado FROM usuarios WHERE email = ?');
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $stmt->bind_result($id, $nombre, $hash, $grado);

                if ($stmt->fetch() && password_verify($password, $hash)) {
                    $_SESSION['user_id'] = $id;
                    $_SESSION['usuario_id'] = $id;
                    $_SESSION['nombre'] = $nombre;
                    $_SESSION['email'] = $email;
                    $_SESSION['rol'] = 'user';
                    $_SESSION['grado'] = $grado;
                    $stmt->close();
                    $redirect = ($grado === 'Padre de familia') ? 'parent_form.php' : 'menu.php';
                    header('Location: ' . $redirect);
                    exit();
                }
                $stmt->close();
                $mensaje = 'Usuario/contraseña no válidos.';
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
    <title>Iniciar Sesión - Doña Pica's</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: Arial, sans-serif; background: linear-gradient(135deg, rgba(102, 83, 76, 0.85), rgba(78, 60, 54, 0.85)), url('https://i.pinimg.com/originals/cb/3b/4b/cb3b4bbe2d9d495e43283f6658001263.gif'); background-size: cover; background-position: center; background-attachment: fixed; color: #3f3f3f; }
        .auth-card { width: min(460px, 95vw); background: #fff; border-radius: 16px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); padding: 30px 26px 26px; }
        .auth-badge { width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(150deg, #2E7D32, #1b5e20); color: #fff; display:grid; place-items:center; margin:-42px auto 12px; font-size:1.4rem; font-weight:800; }
        .auth-title h1{margin:0;font-size:2rem;color:#1e1e1e;} .auth-title p{margin:6px 0 12px;opacity:.78;}
        .tabs{
            display:flex;
            gap:10px;
            justify-content:center;
            align-items:center;
            border:1px solid #D7CCC8;
            border-radius:10px;
            overflow:hidden;
            margin-bottom:18px;
            background:#F5F5F0;
            padding:6px;
            flex-wrap:wrap;
        }
        .tab-btn{
            border:none;
            background:transparent;
            font-weight:700;
            padding:8px 14px;
            cursor:pointer;
            color:#8D6E63;
            transition:.15s;
            border-radius:8px;
            min-width:110px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
        }
        .tab-btn.active{color:#2E7D32;background:#fff;box-shadow:0 6px 18px rgba(0,0,0,.08);} 
        .section{display:none;} .section.active{display:block;}
        .form-group{margin-bottom:14px;} label{display:block;margin-bottom:5px;font-weight:600;color:#66534c;} input{width:100%;padding:10px 12px;border:1px solid #D7CCC8;border-radius:8px;font-size:.95rem;}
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
    <div class="auth-title"><h1>¡Bienvenido!</h1><p>Inicia sesión en Doña Pica's</p></div>

    <div class="tabs"><button class="tab-btn active" id="tab-user">Estudiante</button><button class="tab-btn" id="tab-qr">Iniciar con QR</button><button class="tab-btn" id="tab-admin">Administrador</button></div>

    <?php if ($mensaje): ?><div class="msg-error"><?php echo htmlspecialchars($mensaje); ?></div><?php endif; ?>
    <?php if ($registro_qr): ?>
        <div class="info-box">Se generó tu código QR personal. Escanéalo para iniciar sesión directamente en tu cuenta.</div>
        <div style="text-align:center;margin:18px 0;">
            <img src="qr.php?data=<?php echo urlencode($registro_qr_url ?: $registro_qr); ?>" alt="Código QR" style="border:1px solid #D7CCC8;border-radius:12px;">
            <div style="margin-top:10px;font-size:.95rem;color:#555;word-break:break-all;">Enlace de inicio directo: <a href="<?php echo htmlspecialchars($registro_qr_url); ?>" target="_blank"><?php echo htmlspecialchars($registro_qr_url); ?></a></div>
            <div style="margin-top:8px;font-size:.95rem;color:#555;word-break:break-all;">Token QR: <?php echo htmlspecialchars($registro_qr); ?></div>
        </div>
    <?php endif; ?>

    <div class="section active" id="section-user">
        <p>Inicia sesión con tu cuenta registrada.</p>
        <form method="POST" class="login-form">
            <input type="hidden" name="role" value="user">
            <div class="form-group"><label for="user-email">Correo Electrónico</label><input type="email" id="user-email" name="email" placeholder="tu@email.com" required></div>
            <div class="form-group"><label for="user-password">Contraseña</label><input type="password" id="user-password" name="password" required></div>
            <button type="submit" class="btn-submit">Iniciar Sesión</button>
        </form>
        <div class="info-box">¿No tienes cuenta? <a href="register.php">Regístrate aquí</a> para usar correo, contraseña, grado y género.</div>
    </div>

    <div class="section" id="section-qr">
        <p>Escanea tu código QR para iniciar sesión automáticamente. No se requiere Google ni vinculaciones externas.</p>
        <div id="qr-scanner" style="width:100%;min-height:250px;background:#f8f8f2;border:1px solid #D7CCC8;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#8D6E63;">Pulsa 'Iniciar cámara' para comenzar.</div>
        <form method="POST" class="login-form" id="qr-form">
            <input type="hidden" name="role" value="user">
            <input type="hidden" name="qr_code" id="qr_code_input">
            <button type="button" class="btn-submit" id="start-scan">Iniciar cámara</button>
            <button type="button" class="btn-submit" id="stop-scan" style="margin-top:10px;display:none;background:#8D6E63;">Detener cámara</button>
        </form>
        <div class="info-box" style="margin-top:14px;">Si no puedes usar la cámara, pega aquí tu código QR token:<br>
            <input type="text" id="qr_code_manual" placeholder="Pega el token QR aquí" style="width:100%;margin-top:8px;padding:10px;border:1px solid #D7CCC8;border-radius:8px;font-size:.95rem;">
            <button type="button" class="btn-submit" id="submit-qr-manual" style="margin-top:10px;">Iniciar sesión con QR manual</button>
        </div>
    </div>

    <div class="section" id="section-admin">
        <p>Inicia sesión como administrador (usuario <strong>admin</strong> y contraseña <strong>admin123</strong> o cuenta almacenada en tabla <code>administradores</code>).</p>
        <form method="POST" class="login-form">
            <input type="hidden" name="role" value="admin">
            <div class="form-group"><label for="email">Usuario</label><input type="text" id="email" name="email" placeholder="admin" required></div>
            <div class="form-group"><label for="password">Contraseña</label><input type="password" id="password" name="password" placeholder="admin123" required></div>
            <button type="submit" class="btn-submit">Iniciar como Admin</button>
        </form>
    </div>

    <a href="index.php" class="btn-inicio"><i class="fas fa-home"></i> Ir a Inicio</a>
</div>

<script>
    const tabUser = document.getElementById('tab-user');
    const tabAdmin = document.getElementById('tab-admin');
    const sectionUser = document.getElementById('section-user');
    const sectionAdmin = document.getElementById('section-admin');

    const tabQr = document.getElementById('tab-qr');
    const sectionQr = document.getElementById('section-qr');
    const startScan = document.getElementById('start-scan');
    const stopScan = document.getElementById('stop-scan');
    const qrCodeInput = document.getElementById('qr_code_input');
    const qrCodeManual = document.getElementById('qr_code_manual');
    const submitQrManual = document.getElementById('submit-qr-manual');
    let html5QrCode = null;

    tabUser.addEventListener('click', () => {
        tabUser.classList.add('active');
        tabQr.classList.remove('active');
        tabAdmin.classList.remove('active');
        sectionUser.classList.add('active');
        sectionQr.classList.remove('active');
        sectionAdmin.classList.remove('active');
    });

    tabQr.addEventListener('click', () => {
        tabQr.classList.add('active');
        tabUser.classList.remove('active');
        tabAdmin.classList.remove('active');
        sectionQr.classList.add('active');
        sectionUser.classList.remove('active');
        sectionAdmin.classList.remove('active');
    });

    tabAdmin.addEventListener('click', () => {
        tabAdmin.classList.add('active');
        tabQr.classList.remove('active');
        tabUser.classList.remove('active');
        sectionAdmin.classList.add('active');
        sectionUser.classList.remove('active');
        sectionQr.classList.remove('active');
    });

    function stopCamera() {
        if (html5QrCode) {
            html5QrCode.stop().catch(() => {});
            html5QrCode.clear().catch(() => {});
            html5QrCode = null;
        }
        stopScan.style.display = 'none';
        startScan.style.display = 'inline-block';
    }

    startScan.addEventListener('click', () => {
        if (!window.Html5Qrcode) {
            alert('No se puede iniciar la cámara. Comprueba tu conexión o recarga la página.');
            return;
        }

        html5QrCode = new Html5Qrcode('qr-scanner');
        html5QrCode.start({ facingMode: 'environment' }, { fps: 10, qrbox: 250 }, qrCodeMessage => {
            qrCodeInput.value = qrCodeMessage;
            stopCamera();
            document.getElementById('qr-form').submit();
        }, () => {
            // Ignorar errores de escaneo continuo
        }).then(() => {
            stopScan.style.display = 'inline-block';
            startScan.style.display = 'none';
        }).catch(err => {
            alert('No se pudo iniciar la cámara: ' + err);
        });
    });

    stopScan.addEventListener('click', () => {
        stopCamera();
    });

    submitQrManual.addEventListener('click', () => {
        const token = qrCodeManual.value.trim();
        if (!token) {
            alert('Ingresa el token QR primero.');
            return;
        }
        qrCodeInput.value = token;
        document.getElementById('qr-form').submit();
    });
</script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js"></script>
</body>
</html>
