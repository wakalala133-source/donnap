<?php
session_start();
require_once 'conexion.php';

// Verificar si hay productos en el carrito
if (empty($_SESSION['carrito'])) {
    header('Location: carrito.php?error=carrito_vacio');
    exit;
}

// Verificar si el usuario está logueado
$usuario_id = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? null;
if (!$usuario_id) {
    header('Location: login.php?error=debes_ingresar');
    exit;
}

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validar datos del formulario
    $errores = [];
    
    $grado_destino = trim($_POST['grado'] ?? '');
    $metodo_pago = trim($_POST['metodo_pago'] ?? 'nequi'); // obtener del formulario
    $notas = trim($_POST['notas'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    
    // Validaciones básicas
    if (empty($grado_destino)) {
        $errores[] = "Debes especificar el grado de destino";
    }

    // Validación de comprobante (solo Nequi)
    if ($metodo_pago === 'nequi') {
        if (empty($_FILES['comprobante']['name'])) {
            $errores[] = "Debes adjuntar el comprobante de pago de Nequi.";
        } else {
            // Aceptar cualquier imagen
            if ($_FILES['comprobante']['size'] > 10 * 1024 * 1024) {
                $errores[] = 'El comprobante no puede exceder 10MB.';
            }
        }
    }

    // Si hay errores, mostrar el formulario con los errores
    if (!empty($errores)) {
        mostrar_formulario_pedido($errores, $_POST);
        exit;
    }
    
    // Calcular total del carrito
    $total = 0;
    foreach ($_SESSION['carrito'] as $item) {
        $total += $item['precio'] * $item['cantidad'];
    }

    // subir comprobante Nequi
    $comprobantePath = null;
    if (!empty($_FILES['comprobante']['tmp_name'])) {
        $uploadDir = __DIR__ . '/uploads/comprobantes';
        
        // Crear directorio si no existe
        if (!is_dir($uploadDir)) {
            if (!@mkdir($uploadDir, 0777, true)) {
                $errores[] = 'No se pudo crear el directorio para guardar el comprobante.';
            }
        }
        if (!is_writable($uploadDir)) {
            @chmod($uploadDir, 0777);
            if (!is_writable($uploadDir)) {
                $errores[] = 'El directorio de subida no tiene permisos de escritura.';
            }
        }
        
        if (empty($errores)) {
            // Obtener extensión del archivo
            $fileName_parts = explode('.', $_FILES['comprobante']['name']);
            $fileExt = strtolower($fileName_parts[count($fileName_parts) - 1]);
            if (empty($fileExt)) {
                $fileExt = 'jpg';
            }
            
            // Crear nombre único para el archivo
            $fileName = 'comprobante_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
            $target = $uploadDir . '/' . $fileName;
            
            // Intentar guardar el archivo usando move_uploaded_file primero (más confiable)
            if (@move_uploaded_file($_FILES['comprobante']['tmp_name'], $target)) {
                @chmod($target, 0644);
                $comprobantePath = 'uploads/comprobantes/' . $fileName;
            } else {
                // Fallback: leer contenido y usar file_put_contents
                $fileContent = @file_get_contents($_FILES['comprobante']['tmp_name']);
                if ($fileContent !== false && @file_put_contents($target, $fileContent)) {
                    @chmod($target, 0644);
                    $comprobantePath = 'uploads/comprobantes/' . $fileName;
                } else {
                    $errores[] = 'No se pudo guardar el comprobante. Verifica que el archivo sea válido.';
                }
            }
        }
    }

    // Si hay errores en el upload, mostrar el formulario nuevamente
    if (!empty($errores)) {
        mostrar_formulario_pedido($errores, $_POST);
        exit;
    }
    global $conn;
    
    // Iniciar transacción
    $conn->autocommit(false);
    $conn->begin_transaction();
    
    $pedido_id = null;
    try {
        // Insertar el pedido principal
        $sql_pedido = "INSERT INTO pedidos (usuario_id, total, metodo_pago, direccion_entrega, grado_destino, notas, estado, comprobante) 
                       VALUES (?, ?, ?, ?, ?, ?, 'pendiente_verificacion', ?)";
        
        $stmt = $conn->prepare($sql_pedido);
        if (!$stmt) {
            throw new Exception("Error en preparación SQL: " . $conn->error);
        }
        
        $stmt->bind_param("idsssss", $usuario_id, $total, $metodo_pago, $direccion, $grado_destino, $notas, $comprobantePath);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar pedido: " . $stmt->error);
        }
        
        $pedido_id = $conn->insert_id;
        $stmt->close();
        
        // Insertar los detalles del pedido. Mantener 1-1 con carrito y relacionar product_id si existe.
        foreach ($_SESSION['carrito'] as $clave => $item) {
            $subtotal = $item['precio'] * $item['cantidad'];
            $variedad = $item['variedad'] ?? null;
            $producto_id = $item['producto_id'] ?? (is_numeric($clave) ? intval($clave) : null);

            $sql_detalle = "INSERT INTO detalle_pedidos (pedido_id, producto_id, nombre_producto, cantidad, precio_unitario, variedad, subtotal) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql_detalle);
            if (!$stmt) {
                throw new Exception("Error en preparación SQL detalle: " . $conn->error);
            }
            
            $stmt->bind_param("iisidsd",
                $pedido_id,
                $producto_id,
                $item['nombre'], 
                $item['cantidad'], 
                $item['precio'], 
                $variedad, 
                $subtotal
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error al insertar detalle: " . $stmt->error);
            }
            
            // Actualizar stock del producto restando la cantidad comprada
            if ($producto_id) {
                $updateStock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $updateStock->bind_param("ii", $item['cantidad'], $producto_id);
                $updateStock->execute();
                $updateStock->close();
            }
            
            $stmt->close();
        }
        
        // Confirmar transacción
        $conn->commit();
        $conn->autocommit(true);
        
        // Limpiar el carrito
        $_SESSION['carrito'] = [];
        
        // Redirigir a página de éxito
        header("Location: pedido_exitoso.php?id=$pedido_id");
        exit;
        
    } catch (Exception $e) {
        // Revertir cambios si hay error
        $conn->rollback();
        $conn->autocommit(true);
        $errores[] = "Error al procesar el pedido: " . $e->getMessage();
        mostrar_formulario_pedido($errores, $_POST);
    }
    
} else {
    // Mostrar el formulario de pedido
    mostrar_formulario_pedido();
}

function mostrar_formulario_pedido($errores = [], $datos_previos = []) {
    $total = 0;
    foreach ($_SESSION['carrito'] as $item) {
        $total += $item['precio'] * $item['cantidad'];
    }
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Finalizar Pedido - Doña Pica's</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <link rel="stylesheet" href="menu.css">
        <style>
            /* ──────────────────────────────────────
               VARIABLES (igual que en menú y about)
               ────────────────────────────────────── */
            :root {
                --cafe-oscuro: #5D4037;
                --cafe-medio: #8D6E63;
                --cafe-claro: #D7CCC8;
                --verde-esmeralda: #2E7D32;
                --verde-claro: #4CAF50;
                --amarillo: #FFC107;
                --amarillo-oro: #FFB300;
                --beige: #F5F5F0;
                --blanco: #FFFFFF;
                --gris-claro: #FAFAFA;
                --rojo-suave: #E53935;
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Arial', sans-serif;
                background-color: var(--beige);
                color: var(--cafe-oscuro);
                line-height: 1.6;
            }

            .container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 0 1rem;
            }

            /* Header (exacto como en las otras páginas) */
            .header-main {
                background-color: var(--blanco);
                padding: 1rem 0;
                border-bottom: 1px solid var(--cafe-claro);
                position: sticky;
                top: 0;
                z-index: 1000;
            }

            .header-content {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 2rem;
            }

            .logo {
                display: flex;
                align-items: center;
                gap: 0.8rem;
                flex-shrink: 0;
            }

            .logo-icon {
                background-color: var(--verde-esmeralda);
                color: var(--blanco);
                width: 45px;
                height: 45px;
                border-radius: 50%;
                display: grid;
                place-items: center;
                font-size: 1.2rem;
                border: 2px solid var(--amarillo);
            }

            .logo-text h1 {
                font-size: 1.5rem;
                color: var(--cafe-oscuro);
                font-weight: bold;
                margin-bottom: 0.1rem;
            }

            .logo-text p {
                color: var(--cafe-medio);
                font-size: 0.8rem;
                font-weight: 500;
            }

            .main-nav ul {
                display: flex;
                list-style: none;
                gap: 1.5rem;
                justify-content: center;
            }

            .main-nav a {
                color: var(--cafe-oscuro);
                text-decoration: none;
                font-weight: bold;
                font-size: 1rem;
                padding: 0.5rem 0;
                position: relative;
                transition: color 0.3s;
            }

            .main-nav a:hover,
            .main-nav a.active {
                color: var(--verde-esmeralda);
            }

            .main-nav a::after {
                content: '';
                position: absolute;
                bottom: 0;
                left: 0;
                width: 0;
                height: 2px;
                background-color: var(--amarillo);
                transition: width 0.3s;
            }

            .main-nav a:hover::after,
            .main-nav a.active::after {
                width: 100%;
            }

            .cart-icon {
                color: var(--cafe-oscuro);
                font-size: 1.2rem;
                text-decoration: none;
                position: relative;
            }

            .menu-toggle {
                display: none;
                background: none;
                border: none;
                color: var(--cafe-oscuro);
                font-size: 1.5rem;
                cursor: pointer;
            }

            /* Hero (consistente con menú y about) */
            .hero {
                background: linear-gradient(rgba(93, 64, 55, 0.85), rgba(93, 64, 55, 0.9)), 
                            url('https://images.unsplash.com/photo-1557804506-669a67965ba0?auto=format&fit=crop&w=1350&q=80');
                background-size: cover;
                background-position: center;
                color: var(--blanco);
                text-align: center;
                padding: 3rem 1rem 2.5rem;
                margin-bottom: 2rem;
            }

            .hero h1 {
                font-size: 2.5rem;
                margin-bottom: 0.8rem;
                font-weight: bold;
                text-shadow: 2px 2px 6px rgba(0,0,0,0.4);
            }

            .hero p {
                font-size: 1.2rem;
                max-width: 700px;
                margin: 0 auto;
                opacity: 0.95;
            }

            /* Checkout container */
            .checkout-container {
                max-width: 1200px;
                margin: 2rem auto;
                padding: 0 1rem;
                display: grid;
                grid-template-columns: 1fr 400px;
                gap: 30px;
            }

            /* Form Section */
            .form-section {
                background: var(--blanco);
                border-radius: 12px;
                padding: 30px;
                box-shadow: 0 4px 16px rgba(0,0,0,0.08);
                border: 1px solid var(--cafe-claro);
            }

            .form-section h2 {
                color: var(--cafe-oscuro);
                margin-bottom: 25px;
                padding-bottom: 10px;
                border-bottom: 2px solid var(--amarillo);
                font-size: 1.8rem;
                font-weight: bold;
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .form-section h2 i {
                color: var(--verde-esmeralda);
            }

            /* Summary Section */
            .summary-section {
                background: var(--blanco);
                border-radius: 12px;
                padding: 30px;
                box-shadow: 0 4px 16px rgba(0,0,0,0.08);
                border: 1px solid var(--cafe-claro);
                height: fit-content;
                position: sticky;
                top: 100px;
            }

            .summary-section h2 {
                color: var(--cafe-oscuro);
                margin-bottom: 25px;
                padding-bottom: 10px;
                border-bottom: 2px solid var(--amarillo);
                font-size: 1.8rem;
                font-weight: bold;
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .summary-section h2 i {
                color: var(--verde-esmeralda);
            }

            /* Formulario */
            .form-group {
                margin-bottom: 1.6rem;
            }

            .form-group label {
                display: block;
                margin-bottom: 8px;
                color: var(--cafe-medio);
                font-weight: 500;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                width: 100%;
                padding: 1rem;
                border: 1px solid var(--cafe-claro);
                border-radius: 8px;
                font-size: 1rem;
                background: var(--blanco);
                transition: border-color 0.3s;
                color: var(--cafe-oscuro);
            }

            .form-group input:focus,
            .form-group select:focus,
            .form-group textarea:focus {
                outline: none;
                border-color: var(--verde-esmeralda);
                box-shadow: 0 0 0 3px rgba(46,125,50,0.15);
            }

            .method-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 14px;
                margin-top: 6px;
            }

            .method-card {
                border: 1px solid var(--cafe-claro);
                background: var(--gris-claro);
                border-radius: 12px;
                padding: 18px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-direction: column;
                font-weight: 700;
                color: var(--cafe-oscuro);
                transition: all 0.2s;
                min-height: 110px;
            }

            .method-card.active {
                border-color: var(--amarillo);
                background: #fff8e6;
                box-shadow: 0 4px 12px rgba(255,107,0,0.2);
            }

            .method-card i {
                font-size: 2rem;
                margin-bottom: 8px;
            }

            .comprobante-box {
                border: 2px dashed #bdbdbd;
                border-radius: 12px;
                padding: 25px;
                text-align: center;
                color: #666;
                background: #fff;
                margin-bottom: 12px;
            }

            .comprobante-box input[type="file"] {
                margin-top: 12px;
            }

            .radio-group, .radio-option { display: none; }


            .error-message {
                background: #fee;
                color: var(--rojo-suave);
                padding: 15px;
                border-radius: 10px;
                margin-bottom: 20px;
                border-left: 4px solid var(--rojo-suave);
            }

            .error-message ul {
                margin-left: 20px;
                margin-top: 10px;
            }

            .cart-item {
                display: flex;
                justify-content: space-between;
                padding: 15px 0;
                border-bottom: 1px solid var(--cafe-claro);
            }

            .cart-item:last-child {
                border-bottom: none;
            }

            .cart-item-info {
                flex: 1;
            }

            .cart-item-name {
                font-weight: 600;
                color: var(--cafe-oscuro);
            }

            .cart-item-details {
                font-size: 0.9em;
                color: var(--cafe-medio);
            }

            .cart-item-price {
                font-weight: 600;
                color: var(--verde-esmeralda);
            }

            .total {
                display: flex;
                justify-content: space-between;
                font-size: 1.4em;
                font-weight: 700;
                margin: 20px 0;
                padding-top: 20px;
                border-top: 2px solid var(--amarillo);
                color: var(--cafe-oscuro);
            }

            .total span:last-child {
                color: var(--verde-esmeralda);
            }

            .btn-submit {
                width: 100%;
                padding: 1rem 2rem;
                background-color: var(--amarillo);
                color: var(--cafe-oscuro);
                border: none;
                border-radius: 30px;
                font-weight: bold;
                font-size: 1.1rem;
                cursor: pointer;
                transition: all 0.3s;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.8rem;
            }

            .btn-submit:hover {
                background-color: var(--verde-esmeralda);
                color: var(--blanco);
                transform: translateY(-3px);
            }

            .btn-submit i {
                font-size: 1.2rem;
            }

            .back-link {
                display: inline-block;
                margin: 1rem 2rem;
                color: var(--cafe-oscuro);
                text-decoration: none;
                font-weight: 500;
                transition: color 0.3s;
            }

            .back-link:hover {
                color: var(--verde-esmeralda);
                text-decoration: underline;
            }

            .info-box {
                margin-top: 2rem;
                padding: 1.5rem;
                background: var(--gris-claro);
                border-radius: 12px;
                border-left: 5px solid var(--verde-esmeralda);
                font-size: 0.95rem;
                color: var(--cafe-medio);
            }

            .info-box i {
                color: var(--verde-esmeralda);
                margin-right: 8px;
            }

            /* Footer (igual que en las otras páginas) */
            footer {
                background-color: var(--cafe-oscuro);
                color: var(--blanco);
                padding: 3rem 1rem 1.5rem;
                margin-top: 4rem;
            }

            .footer-container {
                max-width: 1200px;
                margin: 0 auto;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 2rem;
                margin-bottom: 2rem;
            }

            .footer-section h3 {
                color: var(--amarillo);
                margin-bottom: 1rem;
                font-size: 1.2rem;
            }

            .footer-section ul {
                list-style: none;
            }

            .footer-section li {
                margin-bottom: 0.6rem;
                font-size: 0.95rem;
            }

            .social-icons {
                display: flex;
                gap: 1.2rem;
                margin-top: 1.2rem;
            }

            .social-icons a {
                color: var(--cafe-claro);
                font-size: 1.6rem;
                transition: color 0.3s;
            }

            .social-icons a:hover {
                color: var(--amarillo);
            }

            .footer-bottom {
                max-width: 1200px;
                margin: 0 auto;
                text-align: center;
                padding-top: 1.8rem;
                border-top: 1px solid var(--cafe-medio);
                color: var(--cafe-claro);
                font-size: 0.9rem;
            }

            /* Responsive */
            @media (max-width: 900px) {
                .checkout-container {
                    grid-template-columns: 1fr;
                }
                
                .summary-section {
                    position: static;
                }
            }

            @media (max-width: 768px) {
                .hero h1 { font-size: 2.2rem; }
                .hero p { font-size: 1.1rem; }
                
                .main-nav { 
                    display: none; 
                    position: absolute; 
                    top: 100%; left: 0; right: 0; 
                    background: var(--blanco); 
                    padding: 1rem; 
                    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
                }
                .main-nav.active { display: block; }
                .main-nav ul { flex-direction: column; gap: 1rem; }
                .menu-toggle { display: block; }

                .form-section, .summary-section {
                    padding: 20px;
                }
            }

            @media (max-width: 480px) {
                .hero h1 { font-size: 1.8rem; }
                .hero p { font-size: 1rem; }
                .form-section h2, .summary-section h2 { font-size: 1.5rem; }
                .btn-submit { font-size: 1rem; }
            }
        </style>
    </head>
    <body>
        <?php include 'header_nav.php'; ?>

        <!-- Hero Section -->
        <section class="hero">
            <h1>Tu Pedido</h1>
            <p>Revisa tu carrito antes de proceder al pago</p>
        </section>

        <!-- Contenido principal con container -->
        <div class="container">
            <a href="carrito.php" class="back-link"><i class="fas fa-arrow-left"></i> Volver al carrito</a>
        </div>
        
        <div class="checkout-container">
            <div class="form-section">
                <a href="carrito.php" class="back-link"><i class="fas fa-arrow-left"></i> Volver al carrito</a>
                
                <?php if (!empty($errores)): ?>
                    <div style="background:#ffebee; border:1px solid #f44336; padding:12px; border-radius:8px; margin-bottom:20px;">
                        <strong style="color:#c62828;">Errores:</strong>
                        <ul style="margin:8px 0 0 0; padding-left:20px; color:#d32f2f;">
                            <?php foreach ($errores as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <h2><i class="fas fa-credit-card"></i> Método de Pago</h2>
                <p>Método de pago disponible:</p>

                <div class="method-grid" style="margin-bottom:20px;">
                    <div class="method-card active" id="methodNequi" data-value="nequi">
                        <div style="font-size:1.8rem;"></div>
                        Nequi
                    </div>
                    <div class="method-card" id="methodEfectivo" data-value="efectivo">
                        <div style="font-size:1.8rem;"></div>
                        Efectivo
                    </div>
                </div>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="metodo_pago" id="metodo_pago" value="nequi">

                    <h3 id="datos-titulo">Datos para Nequi</h3>
                    <div id="datos-nequi">
                        <div class="form-group"><label>Número Nequi:</label><p><strong>314 5552865</strong></p></div>
                        <div class="form-group"><label>Nombre:</label><p><strong>Doña Pica's</strong></p></div>
                        <div class="form-group"><label>Monto:</label><p><strong>$<?= number_format($total) ?></strong></p></div>
                    </div>
                    <div id="datos-efectivo" style="display:none;">
                        <div class="form-group"><p><strong>Pago en efectivo al recoger el pedido.</strong></p></div>
                    </div>

                    <div class="form-group">
                        <label for="grado">Grado de destino:</label>
                        <select id="grado" name="grado" required>
                            <option value="">-- Selecciona tu grado --</option>
                            <option value="Transición" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === 'Transición') ? 'selected' : '' ?>>Transición</option>
                            <option value="1°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '1°') ? 'selected' : '' ?>>1°</option>
                            <option value="2°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '2°') ? 'selected' : '' ?>>2°</option>
                            <option value="3°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '3°') ? 'selected' : '' ?>>3°</option>
                            <option value="4°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '4°') ? 'selected' : '' ?>>4°</option>
                            <option value="5°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '5°') ? 'selected' : '' ?>>5°</option>
                            <option value="6°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '6°') ? 'selected' : '' ?>>6°</option>
                            <option value="7°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '7°') ? 'selected' : '' ?>>7°</option>
                            <option value="8°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '8°') ? 'selected' : '' ?>>8°</option>
                            <option value="9°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '9°') ? 'selected' : '' ?>>9°</option>
                            <option value="10°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '10°') ? 'selected' : '' ?>>10°</option>
                            <option value="11°" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === '11°') ? 'selected' : '' ?>>11°</option>
                            <option value="Docentes" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === 'Docentes') ? 'selected' : '' ?>>Docentes</option>
                            <option value="Administrativo" <?= (isset($datos_previos['grado']) && $datos_previos['grado'] === 'Administrativo') ? 'selected' : '' ?>>Administrativo</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notas">Notas adicionales (opcional):</label>
                        <textarea id="notas" name="notas" rows="3" placeholder="Ej: Sin cebolla, sin picante..."><?= isset($datos_previos['notas']) ? htmlspecialchars($datos_previos['notas']) : '' ?></textarea>
                    </div>

                    <div class="form-group" id="comprobante-group">
                        <label>Adjunta el comprobante de pago:</label>
                        <div class="comprobante-box">
                            <p>Haz clic para subir tu comprobante</p>
                            <p style="font-size:.9rem;color:#666;">Cualquier imagen - Máximo 10MB</p>
                            <p id="file-status" style="font-size:.8rem;color:#999;">Sin archivos seleccionados</p>
                            <input type="file" name="comprobante" accept="image/*" id="comprobante-input">
                        </div>
                    </div>

                    <div class="form-group" style="background:#fff6e5; border:1px solid #ffe3b8; padding:12px; border-radius:8px;">
                        <strong>Instrucciones:</strong>
                        <ol style="margin-top:8px; line-height:1.5;">
                            <li>Realiza el pago usando Nequi</li>
                            <li>Toma una captura de pantalla del comprobante</li>
                            <li>Súbela aquí y confirma tu pedido</li>
                            <li>Una vez verificado el pago, prepararemos tu pedido</li>
                            <li>Te avisaremos cuando esté listo para recoger</li>
                        </ol>
                    </div>

                    <button type="submit" class="btn-submit">Confirmar Pedido y Pago</button>
                </form>
            </div>

            <div class="summary-section">
                <h2><i class="fas fa-list"></i> Resumen de tu pedido</h2>
                <?php foreach ($_SESSION['carrito'] as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <div class="cart-item-name"><?= htmlspecialchars($item['nombre']) ?> x<?= $item['cantidad'] ?></div>
                        </div>
                        <div class="cart-item-price">$<?= number_format($item['precio'] * $item['cantidad']) ?></div>
                    </div>
                <?php endforeach; ?>

                <div class="total">
                    <span>Total a pagar:</span>
                    <span>$<?= number_format($total) ?></span>
                </div>

                <div class="info-box">
                    <i class="fas fa-info-circle"></i> El pago se procesará exclusivamente por Nequi.
                </div>
            </div>
        </div>

        <!-- Footer añadido para consistencia -->
        <footer>
            <div class="footer-container">
                <div class="footer-section">
                    <h3>Doña Pica's</h3>
                    <p>Sabores caseros que enamoran desde 2020. Preparados con amor y los mejores ingredientes.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Enlaces rápidos</h3>
                    <ul>
                        <li><a href="menu.php" style="color: var(--cafe-claro); text-decoration: none;">Menú</a></li>
                        <li><a href="about.php" style="color: var(--cafe-claro); text-decoration: none;">Sobre nosotros</a></li>
                        <li><a href="contacto.php" style="color: var(--cafe-claro); text-decoration: none;">Contacto</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Horario</h3>
                    <ul>
                        <li>Lunes a Viernes: 7:00 AM - 3:00 PM</li>
                        <li>Sábados:  Cerrado</li>
                        <li>Domingos: Cerrado</li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Síguenos</h3>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Doña Pica's. Todos los derechos reservados.</p>
            </div>
        </footer>

        <!-- Script para el menú toggle (opcional) -->
        <script>
            document.querySelector('.menu-toggle')?.addEventListener('click', function() {
                document.querySelector('.main-nav').classList.toggle('active');
            });

            // Manejar selección de método de pago
            const methodNequi = document.getElementById('methodNequi');
            const methodEfectivo = document.getElementById('methodEfectivo');
            const metodoPagoInput = document.getElementById('metodo_pago');
            const datosTitulo = document.getElementById('datos-titulo');
            const datosNequi = document.getElementById('datos-nequi');
            const datosEfectivo = document.getElementById('datos-efectivo');
            const comprobanteGroup = document.getElementById('comprobante-group');
            const comprobanteInput = document.getElementById('comprobante-input');

            function selectMethod(method) {
                // Remover active de todas
                document.querySelectorAll('.method-card').forEach(card => card.classList.remove('active'));
                // Agregar active al seleccionado
                if (method === 'nequi') {
                    methodNequi.classList.add('active');
                    metodoPagoInput.value = 'nequi';
                    datosTitulo.textContent = 'Datos para Nequi';
                    datosNequi.style.display = 'block';
                    datosEfectivo.style.display = 'none';
                    comprobanteGroup.style.display = 'block';
                    comprobanteInput.required = true;
                } else if (method === 'efectivo') {
                    methodEfectivo.classList.add('active');
                    metodoPagoInput.value = 'efectivo';
                    datosTitulo.textContent = 'Pago en Efectivo';
                    datosNequi.style.display = 'none';
                    datosEfectivo.style.display = 'block';
                    comprobanteGroup.style.display = 'none';
                    comprobanteInput.required = false;
                }
            }

            // Event listeners
            methodNequi.addEventListener('click', () => selectMethod('nequi'));
            methodEfectivo.addEventListener('click', () => selectMethod('efectivo'));

            // Inicialmente Nequi
            selectMethod('nequi');

            // Manejar el cambio de archivo para el comprobante
            const fileStatus = document.getElementById('file-status');

            if (comprobanteInput && fileStatus) {
                comprobanteInput.addEventListener('change', function() {
                    if (this.files.length > 0) {
                        fileStatus.textContent = 'Archivo seleccionado: ' + this.files[0].name;
                        fileStatus.style.color = '#2E7D32'; // Verde para indicar seleccionado
                    } else {
                        fileStatus.textContent = 'Sin archivos seleccionados';
                        fileStatus.style.color = '#999';
                    }
                });
            }
        </script>
    </body>
    </html>
    <?php
}
?>