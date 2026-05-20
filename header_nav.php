<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Asegurar acceso a la conexión global cuando este archivo se incluye desde una función
global $conn;

$nombreUsuario = $_SESSION['nombre'] ?? 'Usuario';
$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$cantidad = 0;
if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $cantidad += intval($item['cantidad'] ?? 0);
    }
}

$profileData = null;
$profileQrUrl = null;
if ($isLoggedIn) {
    require_once __DIR__ . '/conexion.php';
    $stmt = $conn->prepare('SELECT nombre, email, grado, genero, rol, qr_code FROM usuarios WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $stmt->bind_result($profileNombre, $profileEmail, $profileGrado, $profileGenero, $profileRol, $profileQr);
        if ($stmt->fetch()) {
            $profileData = [
                'nombre' => $profileNombre,
                'email' => $profileEmail,
                'grado' => $profileGrado,
                'genero' => $profileGenero,
                'rol' => $profileRol,
                'qr_code' => $profileQr,
            ];
            if (!empty($profileQr)) {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $path = dirname($_SERVER['SCRIPT_NAME']);
                $profileQrUrl = $scheme . '://' . $host . $path . '/qr_login.php?token=' . urlencode($profileQr);
            }
        }
        $stmt->close();
    }
}
?>

<header class="header-main">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">DP</div>
                <div class="logo-text">
                    <h1>Doña Pica's</h1>
                </div>
            </div>

            <nav class="main-nav" id="mainNav">
                <ul>
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="menu.php">Menú</a></li>
                    <?php if ($isLoggedIn && $profileData && ($profileData['grado'] ?? '') === 'Padre de familia'): ?>
                        <li><a href="parent_form.php">Formulario</a></li>
                    <?php endif; ?>
                    <li><a href="pedido_exitoso.php">Pedidos</a></li>
                    <li><a href="about.php">Nosotros</a></li>
                    <li><a href="contact.php">Contacto</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                <a href="carrito.php" class="cart-btn"><i class="fas fa-shopping-cart"></i><?php if ($cantidad > 0): ?><span><?php echo $cantidad; ?></span><?php endif; ?></a>
                <?php if ($isLoggedIn): ?>
                    <span class="user-greeting"><?= htmlspecialchars($nombreUsuario); ?></span>
                    <a class="btn btn-profile" href="javascript:void(0)" id="btnProfile">Cuenta</a>
                    <a class="btn btn-logout" href="logout.php">Salir</a>
                <?php else: ?>
                    <a class="btn btn-login" href="login.php">Iniciar Sesión</a>
                    <a class="btn btn-register" href="register.php">Registrarse</a>
                <?php endif; ?>
            </div>

            <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
        </div>
    </div>
</header>

<?php if ($isLoggedIn && $profileData): ?>
    <div class="profile-modal-overlay" id="profileModal">
        <div class="profile-modal-content">
            <button type="button" class="profile-modal-close" id="profileModalClose">&times;</button>
            <h2>Mi Cuenta</h2>
            <div class="profile-info-grid">
                <div><strong>Nombre completo:</strong></div><div><?= htmlspecialchars($profileData['nombre']); ?></div>
                <div><strong>Correo:</strong></div><div><?= htmlspecialchars($profileData['email']); ?></div>
                <div><strong>Grado:</strong></div><div><?= htmlspecialchars($profileData['grado']); ?></div>
                <div><strong>Género:</strong></div><div><?= htmlspecialchars($profileData['genero']); ?></div>
                <div><strong>Rol / Ocupación:</strong></div><div><?= htmlspecialchars($profileData['rol'] ?: 'Usuario'); ?></div>
            </div>
            <?php if (!empty($profileData['qr_code'])): ?>
                <div class="profile-qr-block">
                    <h3>Código QR personal</h3>
                    <img src="qr.php?data=<?php echo urlencode($profileQrUrl ?: $profileData['qr_code']); ?>" alt="Código QR personal">
                    <?php if ($profileQrUrl): ?>
                        <div style="margin:10px 0;font-size:.95rem;color:#555;word-break:break-all;">Enlace directo: <a href="<?= htmlspecialchars($profileQrUrl); ?>" target="_blank"><?= htmlspecialchars($profileQrUrl); ?></a></div>
                    <?php endif; ?>
                    <p class="profile-qr-token"><?= htmlspecialchars($profileData['qr_code']); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <style>
        .profile-modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
        .profile-modal-content { background: #fff; border-radius: 18px; max-width: 520px; width: 100%; padding: 26px 24px; box-shadow: 0 20px 50px rgba(0,0,0,0.18); position: relative; }
        .profile-modal-close { position: absolute; top: 14px; right: 14px; width: 38px; height: 38px; border: none; border-radius: 50%; background: #e0e0e0; color: #333; font-size: 1.4rem; cursor: pointer; }
        .profile-modal-content h2 { margin-top: 0; margin-bottom: 16px; color: #333; }
        .profile-info-grid { display: grid; grid-template-columns: auto 1fr; gap: 10px 18px; margin-bottom: 20px; color: #444; }
        .profile-info-grid div strong { color: #555; }
        .profile-qr-block { text-align: center; }
        .profile-qr-block h3 { margin: 0 0 12px; color: #444; }
        .profile-qr-block img { max-width: 220px; width: 100%; border: 1px solid #ddd; border-radius: 12px; }
        .profile-qr-token { margin: 12px 0 0; color: #666; font-size: 0.95rem; word-break: break-all; }
        .nav-actions .btn-profile { margin-left: 10px; background: #1976d2; color: #fff; }
        .nav-actions .btn-profile:hover { background: #115293; }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var openBtn = document.getElementById('btnProfile');
            var modal = document.getElementById('profileModal');
            var closeBtn = document.getElementById('profileModalClose');
            if (openBtn && modal) {
                openBtn.addEventListener('click', function() {
                    modal.style.display = 'flex';
                });
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    modal.style.display = 'none';
                });
            }
            if (modal) {
                modal.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            }
        });
    </script>
<?php endif; ?>