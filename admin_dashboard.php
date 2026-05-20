<?php
session_start();
require_once 'conexion.php';
requireAdmin();

// Actualizar estado de pedido (solo admin)
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $pedidoId = intval($_GET['id']);
    $nuevoEstado = $conn->real_escape_string($_GET['status']);
    $estadosValidos = ['pendiente_verificacion', 'verificado', 'preparando', 'listo', 'entregado', 'cancelado'];

    if (in_array($nuevoEstado, $estadosValidos, true)) {
        $stmt = $conn->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
        $stmt->bind_param('si', $nuevoEstado, $pedidoId);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: admin_dashboard.php?tab=orders');
    exit();
}

// Alternar estado de producto activo/inactivo
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id']) && isset($_GET['estado'])) {
    $productId = intval($_GET['id']);
    $estado = intval($_GET['estado']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE productos SET estado = ? WHERE id = ?");
    $stmt->bind_param('ii', $estado, $productId);
    $stmt->execute();
    $stmt->close();

    header('Location: admin_dashboard.php');
    exit();
}

// Eliminar producto
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $stmt->close();
    header('Location: admin_dashboard.php');
    exit();
}

// Actualizar stock de producto
if (isset($_POST['action']) && $_POST['action'] === 'update_stock' && isset($_POST['product_id']) && isset($_POST['stock'])) {
    $productId = intval($_POST['product_id']);
    $stock = intval($_POST['stock']);
    $stmt = $conn->prepare("UPDATE productos SET stock = ? WHERE id = ?");
    $stmt->bind_param('ii', $stock, $productId);
    if ($stmt->execute()) {
        $_SESSION['mensaje_stock'] = 'Stock actualizado correctamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje_stock'] = 'Error al actualizar el stock.';
        $_SESSION['tipo_mensaje'] = 'error';
    }
    $stmt->close();
    header('Location: admin_dashboard.php');
    exit();
}

// Actualizar stock de todos los productos (masivo)
if (isset($_POST['action']) && $_POST['action'] === 'update_all_stock' && isset($_POST['stock_all'])) {
    $stockAll = intval($_POST['stock_all']);
    $stmt = $conn->prepare("UPDATE productos SET stock = ?");
    $stmt->bind_param('i', $stockAll);
    if ($stmt->execute()) {
        $_SESSION['mensaje_stock'] = 'Stock de todos los productos actualizado a ' . $stockAll . '.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje_stock'] = 'Error al actualizar stock masivo.';
        $_SESSION['tipo_mensaje'] = 'error';
    }
    $stmt->close();
    header('Location: admin_dashboard.php');
    exit();
}

// Responder mensaje del admin a padre
if (isset($_POST['action']) && $_POST['action'] === 'send_admin_message' && isset($_POST['request_id']) && isset($_POST['mensaje_admin'])) {
    $requestId = intval($_POST['request_id']);
    $mensajeAdmin = trim($_POST['mensaje_admin']);
    
    if (!empty($mensajeAdmin)) {
        $stmt = $conn->prepare('INSERT INTO parent_messages (request_id, user_id, remitente, mensaje) VALUES (?, ?, ?, ?)');
        $adminId = 0; // Admin no tiene user_id, pero podemos usar 0 o el ID del admin
        $remitente = 'admin';
        $stmt->bind_param('iiss', $requestId, $adminId, $remitente, $mensajeAdmin);
        if ($stmt->execute()) {
            $_SESSION['mensaje_admin'] = 'Mensaje enviado al padre.';
            $_SESSION['tipo_mensaje'] = 'success';
        }
        $stmt->close();
    }
    header('Location: admin_dashboard.php?tab=parents');
    exit();
}

// Obtener mensajes via AJAX
if (isset($_GET['action']) && $_GET['action'] === 'get_messages' && isset($_GET['request_id'])) {
    $requestId = intval($_GET['request_id']);
    
    $stmt = $conn->prepare('SELECT pm.*, u.nombre AS usuario_nombre FROM parent_messages pm LEFT JOIN usuarios u ON pm.user_id = u.id WHERE pm.request_id = ? ORDER BY pm.creado_en ASC');
    $stmt->bind_param('i', $requestId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        while ($msg = $result->fetch_assoc()) {
            $isAdmin = $msg['remitente'] === 'admin';
            $clase = $isAdmin ? 'mensaje-admin' : 'mensaje-padre';
            $remitente = $isAdmin ? 'Admin' : ($msg['usuario_nombre'] ?: 'Padre');
            $fecha = date('d/m/Y H:i', strtotime($msg['creado_en']));
            echo '<div class="mensaje-box ' . $clase . '">';
            echo '<div class="mensaje-remitente">' . htmlspecialchars($remitente) . ' - ' . $fecha . '</div>';
            echo '<div>' . nl2br(htmlspecialchars($msg['mensaje'])) . '</div>';
            echo '</div>';
        }
    } else {
        echo '<p style="color:#999; text-align:center; padding:20px;">No hay mensajes aún. Inicia la conversación escribiendo un mensaje.</p>';
    }
    
    $stmt->close();
    exit();
}

// Asegurar campo estado en tabla productos (activo/inactivo)
$estadoExists = false;
$checkEstado = $conn->query("SHOW COLUMNS FROM productos LIKE 'estado'");
if ($checkEstado && $checkEstado->num_rows > 0) {
    $estadoExists = true;
}
if (!$estadoExists) {
    $conn->query("ALTER TABLE productos ADD COLUMN estado TINYINT(1) NOT NULL DEFAULT 1");
}

// Asegurar campo stock en tabla productos
$stockExists = false;
$checkStock = $conn->query("SHOW COLUMNS FROM productos LIKE 'stock'");
if ($checkStock && $checkStock->num_rows > 0) {
    $stockExists = true;
}
if (!$stockExists) {
    $conn->query("ALTER TABLE productos ADD COLUMN stock INT DEFAULT 15");
}

// Inicializar productos base solo si no hay productos guardados aún
$productosCount = 0;
$countResult = $conn->query("SELECT COUNT(*) AS total FROM productos");
if ($countResult) {
    $data = $countResult->fetch_assoc();
    $productosCount = intval($data['total'] ?? 0);
}
if ($productosCount === 0) {
    require_once 'reiniciar_productos.php';
}

// Listar productos (CRUD)
$query = "SELECT p.id, p.categoria_id, p.nombre, p.descripcion, p.precio, p.precio_grande, p.precio_pequena, p.imagen_url, p.estado, p.stock, c.nombre AS categoria
          FROM productos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          ORDER BY p.id ASC";
$result = $conn->query($query);

// Asegurar productos base extraídos del menú viejo para que admin pueda verlos/editar desde el CRUD
$existingNames = [];
$existingProducts = $conn->query("SELECT nombre FROM productos");
if ($existingProducts) {
    while ($row = $existingProducts->fetch_assoc()) {
        $existingNames[] = mb_strtolower(trim($row['nombre']));
    }
}

// No insertar productos por defecto para evitar duplicados; el admin los crea manualmente desde el CRUD

// No forzar stock mínimo: permitir que el stock llegue a 0
// (El valor por defecto al crear la columna es 15, pero no sobrescribimos stocks existentes)

$result = $conn->query($query);

// Asegurar campo comprobante en tabla pedidos (compatibilidad con versiones antiguas)
$comprobanteExists = false;
$check = $conn->query("SHOW COLUMNS FROM pedidos LIKE 'comprobante'");
if ($check && $check->num_rows > 0) {
    $comprobanteExists = true;
}
if (!$comprobanteExists) {
    $conn->query("ALTER TABLE pedidos ADD COLUMN comprobante VARCHAR(255) NULL");
}

// Listar pedidos (demo)
$ordersQuery = "SELECT ped.id, ped.fecha_pedido, ped.total, ped.estado, ped.metodo_pago, " . ($comprobanteExists ? 'ped.comprobante,' : 'NULL AS comprobante,') . " u.nombre AS cliente
                FROM pedidos ped
                LEFT JOIN usuarios u ON ped.usuario_id = u.id
                ORDER BY ped.id DESC";
$orders = $conn->query($ordersQuery);

$parentRequestsQuery = "SELECT pr.*, u.nombre AS padre_nombre, u.email AS padre_email, u.grado AS padre_grado, 
                        (SELECT COUNT(*) FROM parent_messages pm WHERE pm.request_id = pr.id) AS mensajes_count
                        FROM parent_requests pr
                        JOIN usuarios u ON pr.user_id = u.id
                        ORDER BY pr.creado_en DESC";
$parentRequests = $conn->query($parentRequestsQuery);
$parentRequestsCount = $parentRequests ? $parentRequests->num_rows : 0;

// Variables para el modal de mensajes
$selectedRequestId = isset($_GET['view_messages']) ? intval($_GET['view_messages']) : null;
$selectedRequest = null;
$selectedMessages = [];

if ($selectedRequestId) {
    $stmt = $conn->prepare("SELECT pr.*, u.nombre AS padre_nombre, u.email AS padre_email FROM parent_requests pr JOIN usuarios u ON pr.user_id = u.id WHERE pr.id = ?");
    $stmt->bind_param('i', $selectedRequestId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $selectedRequest = $result->fetch_assoc();
    }
    $stmt->close();
    
    if ($selectedRequest) {
        $stmt = $conn->prepare('SELECT pm.*, u.nombre AS usuario_nombre FROM parent_messages pm LEFT JOIN usuarios u ON pm.user_id = u.id WHERE pm.request_id = ? ORDER BY pm.creado_en ASC');
        $stmt->bind_param('i', $selectedRequestId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $selectedMessages[] = $row;
        }
        $stmt->close();
    }
}

$statsSummary = $conn->query("SELECT COUNT(*) AS pedidos_aceptados, SUM(total) AS ingresos_aceptados FROM pedidos WHERE comprobante IS NOT NULL AND estado IN ('verificado','preparando','listo','entregado')");
$pedidosAceptados = 0;
$ingresosAceptados = 0;
if ($statsSummary) {
    $summary = $statsSummary->fetch_assoc();
    $pedidosAceptados = intval($summary['pedidos_aceptados']);
    $ingresosAceptados = floatval($summary['ingresos_aceptados']);
}

$statsQuery = "SELECT dp.producto_id, dp.nombre_producto, SUM(dp.cantidad) AS total_vendido, SUM(dp.subtotal) AS total_ingresos " .
              "FROM detalle_pedidos dp " .
              "JOIN pedidos ped ON dp.pedido_id = ped.id " .
              "WHERE ped.comprobante IS NOT NULL AND ped.estado IN ('verificado','preparando','listo','entregado') " .
              "GROUP BY dp.producto_id, dp.nombre_producto " .
              "ORDER BY total_vendido DESC " .
              "LIMIT 3";
$statsResult = $conn->query($statsQuery);
$topProducts = [];
$maxVendidos = 0;
if ($statsResult) {
    while ($row = $statsResult->fetch_assoc()) {
        $row['total_vendido'] = intval($row['total_vendido']);
        $row['total_ingresos'] = floatval($row['total_ingresos']);
        $topProducts[] = $row;
        $maxVendidos = max($maxVendidos, $row['total_vendido']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Doña Pica's</title>
    <link rel="stylesheet" href="menu.css">
  <style>
    :root {
        --cafe-oscuro: #66534c;
        --cafe-medio: #8D6E63;
        --cafe-claro: #D7CCC8;
        --verde-esmeralda: #2E7D32;
        --verde-claro: #4CAF50;
        --amarillo: #FFC107;
        --amarillo-oro: #FFB300;
        --beige: #F5F5F0;
        --blanco: #FFFFFF;
        --gris-claro: #FAFAFA;
    }

    body { font-family: Arial, sans-serif; background: linear-gradient(rgba(255,255,255,0.7), rgba(255,255,255,0.7)), url('https://i.pinimg.com/originals/42/da/4d/42da4d9f286a664d49f955265d75a77e.gif'); background-size: cover; background-position: center; background-attachment: fixed; margin:0; }

    .admin-topbar {
        background: linear-gradient(90deg, var(--cafe-oscuro), #4e3c36);
        color: var(--blanco);
        padding: 18px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .admin-topbar h1 { margin: 0; font-size: 2rem; }
    .admin-topbar p { margin: 2px 0 0; font-size: 0.95rem; opacity: 0.9; }
    .topbar-actions a { background: var(--amarillo); color: var(--cafe-oscuro); padding: 9px 14px; border-radius: 8px; text-decoration: none; font-weight: 700; }

    .admin-container { max-width: 1180px; margin: 18px auto 30px; }
    .stats-card { margin-bottom: 22px; }
    .stats-grid { display: grid; grid-template-columns: 1.4fr 0.9fr; gap: 20px; align-items: start; }
    .stats-summary { display:flex; gap:18px; flex-wrap:wrap; justify-content: space-between; margin-bottom:18px; }
    .summary-box { flex:1; min-width:150px; background:#fff; border:1px solid #e3d9d2; border-radius:12px; padding:16px; text-align:center; }
    .summary-box h3 { margin:0 0 10px; font-size:0.98rem; color:#66534c; }
    .summary-box p { margin:0; font-size:1.35rem; font-weight:700; color:#2e7d32; }
    .stats-chart { background:#fcfaf7; border:1px solid #eadfd3; border-radius:16px; padding:18px; }
    .chart-title { margin:0 0 14px; font-size:1.05rem; color:#4c362b; }
    .bar-row { display:flex; align-items:center; gap:10px; margin-bottom:12px; }
    .bar-label { width:30%; min-width:90px; font-size:0.95rem; color:#503c34; }
    .bar-fill { flex:1; height:18px; background:#e7e0dc; border-radius:12px; position:relative; overflow:hidden; }
    .bar-fill-inner { height:100%; border-radius:12px; background: linear-gradient(90deg, #4caf50, #2e7d32); }
    .bar-value { width:50px; text-align:right; font-size:0.9rem; font-weight:700; color:#3b392f; }
    .statistics-table { width:100%; border-collapse: collapse; background:#fff; border:1px solid #ece3e0; border-radius:14px; overflow:hidden; }
    .statistics-table th, .statistics-table td { padding:12px 10px; border-bottom:1px solid #ede7e3; }
    .statistics-table th { background:#f5f2ef; color:#5b4337; }
    .statistics-table tbody tr:hover { background:#faf7f5; }
    .admin-card { background: var(--blanco); border-radius:12px; box-shadow:0 6px 18px rgba(102,83,76,0.12); overflow:hidden; }
    .admin-tabs { display:flex; border-bottom: 2px solid var(--cafe-claro); background: var(--blanco); }
    .tab-button { flex:1; padding: 14px 16px; text-align:center; font-weight: 700; cursor:pointer; color: var(--cafe-medio); border:none; outline:none; background: var(--blanco); }
    .tab-button.active { color: var(--verde-esmeralda); border-bottom: 3px solid var(--amarillo); }
    .tab-content { padding: 18px; }

    .data-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .btn-primary { padding: 10px 15px; border-radius: 8px; background: var(--verde-esmeralda); color: var(--blanco); text-decoration:none; font-weight:700; }
    .btn-secondary { padding: 9px 14px; border-radius: 8px; background: var(--cafe-medio); color: var(--blanco); text-decoration:none; font-weight:700; }

    table { width:100%; border-collapse: collapse; }
    th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid var(--cafe-claro); }
    th { background: var(--gris-claro); font-weight:700; color: var(--cafe-oscuro); }
    tr:hover { background: #f9f6f5; }
    
    .clickable-row {
        transition: all 0.2s ease !important;
    }

    .clickable-row:hover {
        background-color: #f0ede8 !important;
        box-shadow: inset 0 0 8px rgba(102, 83, 76, 0.1) !important;
        transform: scale(1.01) !important;
    }

    .img-cell img { height:45px; width:auto; border-radius:6px; }
    .status-pill { display:inline-block; padding:3px 10px; border-radius:14px; font-size:0.82rem; font-weight:700; }
    .status-pendiente { background:#fff3cd; color:#856404; }
    .status-procesando { background:#d1ecf1; color:#0c5460; }
    .status-listo { background:#d4edda; color:#155724; }
    .status-entregado { background:#c3e6cb; color:#155724; }
    .status-cancelado { background:#f8d7da; color:#721c24; }

    .panel-actions { display:flex; gap:6px; flex-wrap:wrap; }
    .panel-actions a { padding:6px 10px; border-radius:6px; border:1px solid var(--cafe-claro); text-decoration:none; color: var(--cafe-oscuro); font-weight:600; }
    .panel-actions a.btn-edit { background: var(--amarillo); border-color: var(--amarillo-oro); color: var(--cafe-oscuro); }
    .panel-actions a.btn-delete { background: #c62828; border-color: #b71c1c; color: var(--blanco); }

    @media (max-width: 840px) {
        .admin-topbar { flex-direction: column; align-items: flex-start; gap:10px; }
        .admin-topbar h1 { font-size:1.6rem; }
        .data-actions { flex-direction: column; align-items: flex-start; gap: 10px; }
        .tab-button { font-size:0.9rem; }
        th, td { font-size:0.88rem; padding:10px 8px; }
    }

    /* Estilos para modal de mensajes */
    .modal-mensajes {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-contenido {
        background-color: var(--blanco);
        margin: 2% auto;
        padding: 0;
        border-radius: 12px;
        width: 90%;
        max-width: 800px;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 8px 32px rgba(102,83,76,0.25);
    }

    .modal-header {
        background: linear-gradient(135deg, var(--cafe-oscuro), var(--cafe-medio));
        color: var(--blanco);
        padding: 16px 20px;
        border-radius: 12px 12px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid var(--amarillo);
    }

    .modal-header h2 {
        margin: 0;
        font-size: 1.3rem;
    }

    .close-modal {
        color: var(--blanco);
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        border: none;
        background: none;
        padding: 0;
    }

    .close-modal:hover {
        color: var(--amarillo);
    }

    .modal-body {
        flex: 1;
        padding: 16px;
        overflow-y: auto;
        border-bottom: 1px solid var(--cafe-claro);
        background: #fafaf7;
    }

    .modal-body::-webkit-scrollbar {
        width: 8px;
    }

    .modal-body::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .modal-body::-webkit-scrollbar-thumb {
        background: #8D6E63;
        border-radius: 10px;
    }

    .modal-body::-webkit-scrollbar-thumb:hover {
        background: #66534c;
    }

    .mensaje-box {
        margin-bottom: 12px;
        padding: 12px;
        border-radius: 8px;
        word-wrap: break-word;
        animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .mensaje-padre {
        background: #e3f2fd;
        border-left: 4px solid #1976d2;
        text-align: left;
    }

    .mensaje-admin {
        background: #f1f8e9;
        border-left: 4px solid #2e7d32;
        text-align: left;
        margin-left: 20px;
    }

    .mensaje-tiempo {
        font-size: 0.75rem;
        color: #666;
        margin-top: 4px;
    }

    .mensaje-remitente {
        font-weight: bold;
        font-size: 0.85rem;
        margin-bottom: 4px;
    }

    .mensaje-admin .mensaje-remitente {
        color: #2e7d32;
    }

    .mensaje-padre .mensaje-remitente {
        color: #1976d2;
    }

    .modal-footer {
        padding: 16px;
        border-top: 1px solid var(--cafe-claro);
    }

    .respuesta-form {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .respuesta-form textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid var(--cafe-claro);
        border-radius: 8px;
        font-family: Arial, sans-serif;
        resize: vertical;
        min-height: 80px;
        max-height: 120px;
    }

    .respuesta-form textarea:focus {
        outline: none;
        border-color: var(--verde-esmeralda);
        box-shadow: 0 0 4px rgba(46, 125, 50, 0.3);
    }

    .respuesta-form button {
        padding: 10px 16px;
        background: var(--verde-esmeralda);
        color: var(--blanco);
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 700;
    }

    .respuesta-form button:hover {
        background: #1b5e20;
    }
</style>
</head>
<body>
    <div class="admin-topbar">
        <div>
            <h1>Panel Administrador</h1>
            <p>Gestión de Doña Pica's</p>
        </div>
        <div class="topbar-actions">
            <a href="admin_orders.php" style="background: var(--verde-claro); margin-right: 10px;"><i class="fas fa-list"></i> Gestionar Pedidos</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </div>
    </div>

    <?php if (!empty(
        
        
        
        $_SESSION['mensaje_stock']
    )): ?>
        <div style="max-width:1180px;margin:12px auto;">
            <div style="padding:10px 14px;border-radius:8px;background:<?php echo ($_SESSION['tipo_mensaje'] ?? '') === 'success' ? '#e6f4ea' : '#fdecea'; ?>;color:<?php echo ($_SESSION['tipo_mensaje'] ?? '') === 'success' ? '#155724' : '#721c24'; ?>;border:1px solid <?php echo ($_SESSION['tipo_mensaje'] ?? '') === 'success' ? '#c3e6cb' : '#f5c6cb'; ?>;">
                <?php echo htmlspecialchars($_SESSION['mensaje_stock']); unset($_SESSION['mensaje_stock'], $_SESSION['tipo_mensaje']); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="admin-container">
        <!-- ESTADÍSTICAS SIEMPRE VISIBLES -->
        <div class="admin-card stats-card">
            <div class="tab-content" style="display:block;">
                <div class="data-actions" style="justify-content: space-between;">
                    <h2>Estadísticas de Ventas</h2>
                    <span style="color:#6f584f; font-weight:700;">Pedidos con comprobantes aceptados</span>
                </div>
                <div class="stats-summary">
                    <div class="summary-box">
                        <h3>Pedidos aceptados</h3>
                        <p><?php echo number_format($pedidosAceptados, 0, ',', '.'); ?></p>
                    </div>
                    <div class="summary-box">
                        <h3>Ingresos aceptados</h3>
                        <p>$<?php echo number_format($ingresosAceptados, 0, ',', '.'); ?></p>
                    </div>
                    <div class="summary-box">
                        <h3>Productos diferentes</h3>
                        <p><?php echo number_format(count($topProducts), 0, ',', '.'); ?></p>
                    </div>
                </div>
                <div class="stats-grid">
                    <div class="stats-chart">
                        <h3 class="chart-title">Productos más vendidos</h3>
                        <?php if (!empty($topProducts)): ?>
                            <?php foreach ($topProducts as $product): ?>
                                <?php $width = $maxVendidos > 0 ? floor(($product['total_vendido'] / $maxVendidos) * 100) : 0; ?>
                                <div class="bar-row">
                                    <div class="bar-label"><?php echo htmlspecialchars($product['nombre_producto']); ?></div>
                                    <div class="bar-fill"><div class="bar-fill-inner" style="width: <?php echo $width; ?>%;"></div></div>
                                    <div class="bar-value"><?php echo $product['total_vendido']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color:#7a5f52;">No hay ventas aceptadas registradas aún.</p>
                        <?php endif; ?>
                    </div>
                    <table class="statistics-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad vendida</th>
                                <th>Ingresos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topProducts)): ?>
                                <?php foreach ($topProducts as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['nombre_producto']); ?></td>
                                        <td><?php echo number_format($product['total_vendido'], 0, ',', '.'); ?></td>
                                        <td>$<?php echo number_format($product['total_ingresos'], 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" style="text-align:center;">No hay datos disponibles.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CONTENEDOR DE TABS CON CONTENIDO -->
        <div class="admin-card">
            <div class="admin-tabs">
                <button class="tab-button active" data-tab="products">Productos (<?php echo $result ? $result->num_rows : 0; ?>)</button>
                <button class="tab-button" data-tab="parents">Solicitudes padres (<?php echo $parentRequestsCount; ?>)</button>
                <button class="tab-button" data-tab="orders">Pedidos (<?php echo $orders ? $orders->num_rows : 0; ?>)</button>
            </div>

            <div class="tab-content" id="products" style="display:block;">
                <div class="data-actions">
                    <h2>Inventario de Productos</h2>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <form method="POST" style="display:flex; gap:8px; align-items:center;">
                            <input type="hidden" name="action" value="update_all_stock">
                            <input type="number" name="stock_all" placeholder="Cantidad" min="0" style="width:100px;padding:8px;border:1px solid #e3d9d2;border-radius:8px;">
                            <button type="submit" class="btn-secondary">Actualizar todos</button>
                        </form>
                        <a href="admin_product_form.php" class="btn-primary">+ Agregar Producto</a>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Grande</th>
                            <th>Pequeña</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="img-cell"><?php if (!empty($row['imagen_url'])): ?><img src="<?php echo htmlspecialchars($row['imagen_url']); ?>" alt="<?php echo htmlspecialchars($row['nombre']); ?>"><?php else: ?>-<?php endif; ?></td>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($row['categoria'] ?? 'Sin categoría'); ?></td>
                                    <td><?php echo '$' . number_format($row['precio'], 0, ',', '.'); ?></td>
                                    <td><?php echo $row['precio_grande'] !== null ? '$' . number_format($row['precio_grande'], 0, ',', '.') : '-'; ?></td>
                                    <td><?php echo $row['precio_pequena'] !== null ? '$' . number_format($row['precio_pequena'], 0, ',', '.') : '-'; ?></td>
                                    <td>
                                        <form method="POST" style="display:inline-flex; gap:4px; align-items:center;">
                                            <input type="hidden" name="action" value="update_stock">
                                            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                            <input type="number" name="stock" value="<?php echo intval($row['stock']); ?>" min="0" style="width:60px; padding:5px; border:1px solid #ccc; border-radius:4px;">
                                            <button type="submit" style="padding:5px 10px; background:#4CAF50; color:white; border:none; border-radius:4px; cursor:pointer; font-weight:600; font-size:0.8rem;">Actualizar</button>
                                        </form>
                                    </td>
                                    <td><span class="status-pill <?php echo $row['estado'] == 1 ? 'status-listo' : 'status-cancelado'; ?>"><?php echo $row['estado'] == 1 ? 'Activo' : 'Inactivo'; ?></span></td>
                                    <td class="panel-actions">
                                        <a href="admin_product_form.php?id=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                                        <a href="admin_dashboard.php?action=toggle&id=<?php echo $row['id']; ?>&estado=<?php echo $row['estado'] ? 0 : 1; ?>" class="btn-secondary"><?php echo $row['estado'] ? 'Desactivar' : 'Activar'; ?></a>
                                        <a href="admin_dashboard.php?action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Eliminar producto?');">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="9" style="text-align:center;">No hay productos registrados aún.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-content" id="parents" style="display:none;">
                <div class="data-actions">
                    <h2>Solicitudes de Padres</h2>
                    <span style="color:#6f584f; font-weight:700;">Revisa las solicitudes y el historial de comprobantes</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Padre</th>
                            <th>Estudiante</th>
                            <th>Modalidad</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Comprobante</th>
                            <th>Enviado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($parentRequests && $parentRequests->num_rows > 0): ?>
                            <?php while ($request = $parentRequests->fetch_assoc()): ?>
                                <?php
                                    $statusClass = 'status-pendiente';
                                    if ($request['estado'] === 'aprobado') $statusClass = 'status-listo';
                                    if ($request['estado'] === 'rechazado') $statusClass = 'status-cancelado';
                                ?>
                                <tr class="clickable-row" style="cursor:default;">
                                    <td>
                                        <strong><?php echo htmlspecialchars($request['padre_nombre']); ?></strong>
                                        <div style="font-size:0.75rem; color:#999;">👤 <?php echo htmlspecialchars($request['padre_email']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($request['nombre_estudiante']); ?></td>
                                    <td><?php echo htmlspecialchars($request['modalidad_pago']); ?></td>
                                    <td><strong>$<?php echo number_format($request['valor_por_dia'], 2, ',', '.'); ?></strong></td>
                                    <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo htmlspecialchars(ucfirst($request['estado'])); ?></span></td>
                                    <td><?php if (!empty($request['comprobante_url'])): ?><a href="<?php echo htmlspecialchars($request['comprobante_url']); ?>" target="_blank" style="color:#2E7D32; text-decoration:none; font-weight:600;">📎 Ver</a><?php else: ?>-<?php endif; ?></td>
                                    <td><?php echo !empty($request['creado_en']) ? date('d/m/Y H:i', strtotime($request['creado_en'])) : '-'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center; padding:20px;">ℹ️ No hay solicitudes de padres registradas aún.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-content" id="orders" style="display:none;">
                <div class="data-actions">
                    <h2>Gestión de Pedidos</h2>
                    <a href="admin_orders.php" class="btn-primary">↗️ Ir a Gestor de Pedidos Completo</a>
                </div>

                <p style="color:#666; text-align:center; margin:20px 0;">Para una mejor experiencia en la gestión de pedidos con visualización de comprobantes, usa el gestor de pedidos completo.</p>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Pago</th>
                            <th>Fecha</th>
                            <th>Acciones Rápidas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders && $orders->num_rows > 0): ?>
                            <?php while ($order = $orders->fetch_assoc()): ?>
                                <?php
                                $statusClass = 'status-pendiente';
                                switch ($order['estado']) {
                                    case 'pendiente_verificacion': $statusClass = 'status-pendiente'; break;
                                    case 'verificado': $statusClass = 'status-procesando'; break;
                                    case 'preparando': $statusClass = 'status-procesando'; break;
                                    case 'listo': $statusClass = 'status-listo'; break;
                                    case 'entregado': $statusClass = 'status-entregado'; break;
                                    case 'cancelado': $statusClass = 'status-cancelado'; break;
                                }
                                ?>
                                <tr>
                                    <td><?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['cliente'] ?: 'Anónimo'); ?></td>
                                    <td><?php echo '$' . number_format($order['total'], 0, ',', '.'); ?></td>
                                    <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $order['estado'])); ?></span></td>
                                    <td><?php echo htmlspecialchars($order['metodo_pago']); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($order['fecha_pedido'])); ?></td>
                                    <td class="panel-actions">
                                        <a href="admin_orders.php?estado=<?php echo $order['estado']; ?>" class="btn-secondary">Ver</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;">No hay pedidos registrados aún.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Solo controlar los tabs dentro del contenedor específico
        const tabContainer = document.querySelector('.admin-card:last-of-type');
        const tabButtons = tabContainer.querySelectorAll('.tab-button');
        const tabContent = tabContainer.querySelectorAll('.tab-content');

        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-tab');

                tabButtons.forEach(b => b.classList.remove('active'));
                tabContent.forEach(c => c.style.display = 'none');

                btn.classList.add('active');
                document.getElementById(target).style.display = 'block';
            });
        });

        // Funciones para modal de mensajes
        const modal = document.getElementById('modalMensajes');
        const closeBtn = document.querySelector('.close-modal');
        const mensajesContainer = document.getElementById('mensajesContainer');

        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });

        function abrirModalMensajes(requestId, padreName, estudianteName) {
            // Hacer petición AJAX para obtener los mensajes
            fetch('admin_dashboard.php?action=get_messages&request_id=' + requestId)
                .then(response => response.text())
                .then(data => {
                    mensajesContainer.innerHTML = data;
                    document.getElementById('modalHeader').innerText = '💬 Chat con ' + padreName;
                    document.getElementById('infoEstudiante').innerText = '👨‍👩‍👧 Estudiante: ' + estudianteName;
                    document.getElementById('requestIdInput').value = requestId;
                    modal.style.display = 'block';
                    // Scroll al final
                    setTimeout(() => {
                        mensajesContainer.scrollTop = mensajesContainer.scrollHeight;
                    }, 100);
                })
                .catch(error => {
                    console.error('Error:', error);
                    mensajesContainer.innerHTML = '<p style="color:red;text-align:center;padding:20px;">❌ Error al cargar los mensajes</p>';
                    modal.style.display = 'block';
                });
        }

        // Interceptar envío del formulario para recargar mensajes sin recargar la página
        const respuestaForm = document.querySelector('.respuesta-form');
        if (respuestaForm) {
            respuestaForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const requestId = document.getElementById('requestIdInput').value;
                
                fetch('admin_dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // Limpiar textarea y recargar mensajes
                    document.querySelector('.respuesta-form textarea').value = '';
                    // Recargar los mensajes
                    fetch('admin_dashboard.php?action=get_messages&request_id=' + requestId)
                        .then(r => r.text())
                        .then(data => {
                            mensajesContainer.innerHTML = data;
                            setTimeout(() => {
                                mensajesContainer.scrollTop = mensajesContainer.scrollHeight;
                            }, 100);
                        });
                })
                .catch(error => console.error('Error:', error));
            });
        }
    </script>

    <!-- Modal de Mensajes -->
    <div id="modalMensajes" class="modal-mensajes">
        <div class="modal-contenido">
            <div class="modal-header">
                <div style="flex: 1;">
                    <h2 id="modalHeader" style="margin: 0;">💬 Chat con Padre</h2>
                    <div style="font-size: 0.85rem; opacity: 0.9; margin-top: 4px;">
                        <span id="infoEstudiante"></span>
                    </div>
                </div>
                <button class="close-modal">&times;</button>
            </div>
            <div id="mensajesContainer" class="modal-body">
                <!-- Los mensajes se cargarán aquí via AJAX -->
            </div>
            <div class="modal-footer">
                <form method="POST" class="respuesta-form">
                    <input type="hidden" name="action" value="send_admin_message">
                    <input type="hidden" name="request_id" id="requestIdInput" value="">
                    <textarea name="mensaje_admin" placeholder="Escribe tu mensaje al padre..." required></textarea>
                    <button type="submit">📤 Enviar mensaje</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
