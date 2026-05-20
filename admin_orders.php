<?php
session_start();
require_once 'conexion.php';
requireAdmin();

// Actualizar estado de pedido
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $pedidoId = intval($_POST['pedido_id']);
    $nuevoEstado = $conn->real_escape_string($_POST['nuevo_estado']);
    $estadosValidos = ['pendiente_verificacion', 'verificado', 'preparando', 'listo', 'entregado', 'cancelado'];
    $redirectEstado = isset($_POST['estado']) ? $_POST['estado'] : 'pendiente_verificacion';

    if (in_array($nuevoEstado, $estadosValidos, true)) {
        $stmt = $conn->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
        $stmt->bind_param('si', $nuevoEstado, $pedidoId);
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = 'Pedido actualizado correctamente';
            $_SESSION['tipo_mensaje'] = 'success';
        }
        $stmt->close();
    }
    header("Location: admin_orders.php?estado=$redirectEstado");
    exit;
}

// Eliminar pedido
if (isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    $pedidoId = intval($_POST['pedido_id']);
    $redirectEstado = isset($_POST['estado']) ? $_POST['estado'] : 'pendiente_verificacion';
    $stmt = $conn->prepare("DELETE FROM pedidos WHERE id = ?");
    $stmt->bind_param('i', $pedidoId);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['mensaje'] = 'Pedido eliminado correctamente.';
            $_SESSION['tipo_mensaje'] = 'success';
        } else {
            $_SESSION['mensaje'] = 'No se encontró el pedido o ya fue eliminado.';
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }
    $stmt->close();
    header("Location: admin_orders.php?estado=$redirectEstado");
    exit;
}

// Obtener filtro de estado
$filtroEstado = isset($_GET['estado']) ? $_GET['estado'] : 'pendiente_verificacion';
$estadosValidos = ['pendiente_verificacion', 'verificado', 'preparando', 'listo', 'entregado', 'cancelado', 'todos'];

if (!in_array($filtroEstado, $estadosValidos)) {
    $filtroEstado = 'pendiente_verificacion';
}

// Consultar pedidos
if ($filtroEstado === 'todos') {
    $query = "SELECT ped.id, ped.fecha_pedido, ped.total, ped.estado, ped.metodo_pago, ped.comprobante, 
              ped.grado_destino, ped.notas, ped.direccion_entrega, u.nombre AS cliente, u.email
              FROM pedidos ped
              LEFT JOIN usuarios u ON ped.usuario_id = u.id
              ORDER BY ped.fecha_pedido DESC";
} else {
    $query = "SELECT ped.id, ped.fecha_pedido, ped.total, ped.estado, ped.metodo_pago, ped.comprobante, 
              ped.grado_destino, ped.notas, ped.direccion_entrega, u.nombre AS cliente, u.email
              FROM pedidos ped
              LEFT JOIN usuarios u ON ped.usuario_id = u.id
              WHERE ped.estado = ?
              ORDER BY ped.fecha_pedido DESC";
}

if ($filtroEstado === 'todos') {
    $result = $conn->query($query);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $filtroEstado);
    $stmt->execute();
    $result = $stmt->get_result();
}

$detailStmt = $conn->prepare("SELECT nombre_producto, cantidad, variedad, precio_unitario FROM detalle_pedidos WHERE pedido_id = ?");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pedidos - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <style>
        :root {
            --cafe-oscuro: #66534c;
            --cafe-medio: #8D6E63;
            --cafe-claro: #D7CCC8;
            --verde-claro: #4CAF50;
            --amarillo: #FFC107;
            --beige: #F5F5F0;
            --blanco: #FFFFFF;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: linear-gradient(rgba(255,255,255,0.7), rgba(255,255,255,0.7)), url('https://i.pinimg.com/originals/42/da/4d/42da4d9f286a664d49f955265d75a77e.gif'); background-size: cover; background-position: center; background-attachment: fixed; }

        .admin-header {
            background: linear-gradient(90deg, var(--cafe-oscuro), #4e3c36);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-header h1 { font-size: 1.8rem; margin: 0; }

        .admin-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 15px;
        }

        .mensaje {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .mensaje.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .mensaje.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c2c7; }

        .filtros {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filtro-btn {
            padding: 8px 16px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
            font-weight: 600;
        }

        .filtro-btn.active {
            background: var(--cafe-oscuro);
            color: white;
            border-color: var(--cafe-oscuro);
        }

        .filtro-btn:hover { border-color: var(--cafe-oscuro); }

        .pedidos-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        }

        .pedido-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: box-shadow 0.3s;
        }

        .pedido-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.15); }

        .pedido-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .pedido-id {
            font-weight: bold;
            font-size: 1.1rem;
            color: var(--cafe-oscuro);
        }

        .estado-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .estado-pendiente { background: #fff3cd; color: #856404; }
        .estado-verificado { background: #d1ecf1; color: #0c5460; }
        .estado-preparando { background: #d1ecf1; color: #0c5460; }
        .estado-listo { background: #d4edda; color: #155724; }
        .estado-entregado { background: #c3e6cb; color: #155724; }
        .estado-cancelado { background: #f8d7da; color: #721c24; }

        .pedido-info {
            font-size: 0.9rem;
            margin: 10px 0;
            padding: 8px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .pedido-info strong { color: var(--cafe-oscuro); }

        .pedido-items {
            margin: 10px 0;
            padding: 12px 14px;
            background: #fff7e6;
            border: 1px solid #ffe0b2;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .pedido-items ul { list-style: disc inside; margin: 0; padding-left: 16px; }

        .pedido-items li { margin-bottom: 6px; }

        .comprobante-section {
            margin: 15px 0;
            padding: 10px;
            background: #f0f8ff;
            border-radius: 6px;
            border-left: 4px solid #0066cc;
        }

        .comprobante-section h4 {
            margin: 0 0 10px 0;
            color: #0066cc;
        }

        .comprobante-img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 6px;
            border: 1px solid #ddd;
            cursor: pointer;
        }

        .comprobante-img:hover { border-color: #0066cc; }

        .acciones {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .accion-btn {
            flex: 1;
            min-width: 80px;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.85rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .accion-btn.verificar { background: var(--verde-claro); color: white; }
        .accion-btn.preparar { background: var(--amarillo); color: #333; }
        .accion-btn.listo { background: #17a2b8; color: white; }
        .accion-btn.entregar { background: #6f42c1; color: white; }
        .accion-btn.rechazar { background: #dc3545; color: white; }

        .accion-btn:hover { opacity: 0.9; transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.2); }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }

        .modal.active { display: flex; }

        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 90vw;
            max-height: 90vh;
            overflow: auto;
        }

        .modal-close {
            float: right;
            font-size: 2rem;
            cursor: pointer;
            color: #999;
        }

        .modal-close:hover { color: #333; }

        @media (max-width: 768px) {
            .pedidos-grid {
                grid-template-columns: 1fr;
            }
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div>
            <h1>Gestión de Pedidos</h1>
            <p style="margin: 5px 0 0; opacity: 0.9;">Administración de órdenes</p>
        </div>
        <div>
            <a href="admin_dashboard.php" style="color:white; text-decoration:none; background:var(--amarillo); color:#333; padding:8px 16px; border-radius:6px; font-weight:bold;">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="admin-container">
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="mensaje <?= $_SESSION['tipo_mensaje'] ?>" style="display:block;">
                <?= htmlspecialchars($_SESSION['mensaje']) ?>
            </div>
            <?php unset($_SESSION['mensaje']); unset($_SESSION['tipo_mensaje']); ?>
        <?php endif; ?>

        <div class="filtros">
            <a href="admin_orders.php?estado=pendiente_verificacion" class="filtro-btn <?= $filtroEstado === 'pendiente_verificacion' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i> Pendientes
            </a>
            <a href="admin_orders.php?estado=verificado" class="filtro-btn <?= $filtroEstado === 'verificado' ? 'active' : '' ?>">
                <i class="fas fa-check"></i> Verificados
            </a>
            <a href="admin_orders.php?estado=preparando" class="filtro-btn <?= $filtroEstado === 'preparando' ? 'active' : '' ?>">
                <i class="fas fa-utensils"></i> Preparando
            </a>
            <a href="admin_orders.php?estado=listo" class="filtro-btn <?= $filtroEstado === 'listo' ? 'active' : '' ?>">
                <i class="fas fa-box"></i> Listo
            </a>
            <a href="admin_orders.php?estado=entregado" class="filtro-btn <?= $filtroEstado === 'entregado' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Entregados
            </a>
            <a href="admin_orders.php?estado=todos" class="filtro-btn <?= $filtroEstado === 'todos' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> Todos
            </a>
        </div>

        <div class="pedidos-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($pedido = $result->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <div class="pedido-id">#<?= str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) ?></div>
                            <div class="estado-badge estado-<?= str_replace('_', '-', $pedido['estado']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $pedido['estado'])) ?>
                            </div>
                        </div>

                        <div class="pedido-info">
                            <strong>Cliente:</strong> <?= htmlspecialchars($pedido['cliente'] ?? 'Anónimo') ?><br>
                            <strong>Email:</strong> <?= htmlspecialchars($pedido['email'] ?? '-') ?>
                        </div>

                        <div class="pedido-info">
                            <strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])) ?><br>
                            <strong>Total:</strong> $<?= number_format($pedido['total'], 0, ',', '.') ?><br>
                            <strong>Método:</strong> <?= htmlspecialchars(ucfirst($pedido['metodo_pago'])) ?>
                        </div>

                        <div class="pedido-info">
                            <strong>Grado:</strong> <?= htmlspecialchars($pedido['grado_destino'] ?? '-') ?><br>
                            <?php if (!empty($pedido['direccion_entrega'])): ?>
                                <strong>Dirección:</strong> <?= htmlspecialchars($pedido['direccion_entrega']) ?><br>
                            <?php endif; ?>
                            <?php if (!empty($pedido['notas'])): ?>
                                <strong>Notas:</strong> <?= htmlspecialchars($pedido['notas']) ?><br>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($pedido['comprobante'])): ?>
                            <div class="comprobante-section">
                                <h4>Comprobante de Pago</h4>
                                <img src="<?= htmlspecialchars($pedido['comprobante']) ?>" alt="Comprobante" class="comprobante-img" onclick="abrirModal(this)">
                                <small style="display:block; margin-top:8px; color:#666;">Click para ver a mayor tamaño</small>
                            </div>
                        <?php else: ?>
                            <div class="comprobante-section" style="background:#fff3cd; border-left-color:#ffc107; color:#856404;">
                                <strong>Sin comprobante</strong>
                            </div>
                        <?php endif; ?>

                        <?php
                        $detailItems = [];
                        if ($detailStmt) {
                            $detailStmt->bind_param('i', $pedido['id']);
                            $detailStmt->execute();
                            $detailResult = $detailStmt->get_result();
                            if ($detailResult) {
                                while ($detail = $detailResult->fetch_assoc()) {
                                    $detailItems[] = $detail;
                                }
                            }
                        }
                        ?>

                        <div class="pedido-items">
                            <strong>Productos pedidos:</strong>
                            <?php if (!empty($detailItems)): ?>
                                <ul>
                                    <?php foreach ($detailItems as $item): ?>
                                        <li>
                                            <?= intval($item['cantidad']) ?> × <?= htmlspecialchars($item['nombre_producto']) ?>
                                            <?php if (!empty($item['variedad'])): ?>
                                                (<?= htmlspecialchars($item['variedad']) ?>)
                                            <?php endif; ?>
                                            - $<?= number_format(floatval($item['precio_unitario']), 0, ',', '.') ?> c/u
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p style="margin:0; color:#775b44;">No hay detalles de productos disponibles.</p>
                            <?php endif; ?>
                        </div>

                        <div class="acciones">
                            <?php if ($filtroEstado !== 'todos'): ?>
                                <?php if ($pedido['estado'] === 'pendiente_verificacion'): ?>
                                    <form method="POST" style="flex:1;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="verificado">
                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                        <button type="submit" class="accion-btn verificar" style="width:100%;">
                                            <i class="fas fa-check"></i> Verificar
                                        </button>
                                    </form>
                                    <form method="POST" style="flex:1;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="cancelado">
                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                        <button type="submit" class="accion-btn rechazar" style="width:100%;" onclick="return confirm('¿Rechazar este pedido?');">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    </form>
                                <?php elseif ($pedido['estado'] === 'verificado'): ?>
                                    <form method="POST" style="flex:1;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="preparando">
                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                        <button type="submit" class="accion-btn preparar" style="width:100%;">
                                            <i class="fas fa-utensils"></i> Preparar
                                        </button>
                                    </form>
                                <?php elseif ($pedido['estado'] === 'preparando'): ?>
                                    <form method="POST" style="flex:1;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="listo">
                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                        <button type="submit" class="accion-btn listo" style="width:100%;">
                                            <i class="fas fa-box"></i> Listo
                                        </button>
                                    </form>
                                <?php elseif ($pedido['estado'] === 'listo'): ?>
                                    <form method="POST" style="flex:1;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="entregado">
                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                        <button type="submit" class="accion-btn entregar" style="width:100%;">
                                            <i class="fas fa-check-circle"></i> Entregado
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" style="flex:1;">
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                    <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                                    <button type="submit" class="accion-btn rechazar" style="width:100%;" onclick="return confirm('Eliminar este pedido? Esta acción es irreversible.');">
                                        <i class="fas fa-trash-alt"></i> Eliminar pedido
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column:1/-1; text-align:center; padding:40px; background:white; border-radius:10px;">
                    <i class="fas fa-inbox" style="font-size:3rem; color:#ccc; margin-bottom:10px;"></i>
                    <p style="color:#999; font-size:1.1rem;">No hay pedidos en esta categoría</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="modalComprobante" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="cerrarModal()">&times;</span>
            <img id="modalImg" src="" alt="Comprobante" style="max-width:100%; border-radius:8px;">
        </div>
    </div>

    <script>
        function abrirModal(img) {
            document.getElementById('modalImg').src = img.src;
            document.getElementById('modalComprobante').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalComprobante').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modalComprobante');
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        }
    </script>
</body>
</html>
