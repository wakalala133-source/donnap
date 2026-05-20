<?php
session_start();
require_once 'conexion.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = intval($_SESSION['user_id']);
$pedido_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$order = null;
$orders = [];

if ($pedido_id > 0) {
    $stmt = $conn->prepare("SELECT id, fecha_pedido, total, estado, metodo_pago, grado_destino, notas, comprobante, direccion_entrega FROM pedidos WHERE id = ? AND usuario_id = ?");
    $stmt->bind_param('ii', $pedido_id, $user_id);
    if (!$stmt->execute()) {
        die("Error en consulta de pedido: " . $stmt->error);
    }
    $res = $stmt->get_result();
    $order = $res->fetch_assoc();
    $stmt->close();

    if ($order) {
        $estadoKey = $order['estado'];
        $estadoTextMap = [
            'pendiente_verificacion' => 'Pendiente de verificación',
            'verificado' => 'Pago verificado',
            'preparando' => 'Preparando',
            'listo' => 'Listo para recoger',
            'entregado' => 'Entregado',
            'cancelado' => 'Pedido rechazado',
        ];
        $order['estado_texto'] = $estadoTextMap[$estadoKey] ?? ucfirst(str_replace('_', ' ', $estadoKey));
        
        // Obtener detalles del pedido
        $detailStmt = $conn->prepare("SELECT nombre_producto, cantidad, precio_unitario, variedad FROM detalle_pedidos WHERE pedido_id = ?");
        $detailStmt->bind_param('i', $pedido_id);
        $detailStmt->execute();
        $detailRes = $detailStmt->get_result();
        $order['items'] = $detailRes->fetch_all(MYSQLI_ASSOC);
        $detailStmt->close();
    }
}

$stmt2 = $conn->prepare("SELECT id, fecha_pedido, total, estado, metodo_pago FROM pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC");
$stmt2->bind_param('i', $user_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
$orders = $res2->fetch_all(MYSQLI_ASSOC);
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado - Doña Pica's</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <style>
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
            background: linear-gradient(135deg, rgba(93, 64, 55, 0.85) 0%, rgba(141, 110, 99, 0.85) 100%), url('https://i.pinimg.com/736x/47/49/fc/4749fccbc993851cbe1f93950ee296ed.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .success-card {
            background: var(--blanco);
            border-radius: 20px;
            padding: 40px;
            max-width: 900px;
            box-shadow: 0 20px 60px rgba(93, 64, 55, 0.3);
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--verde-esmeralda), var(--verde-claro));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            color: var(--blanco);
            font-size: 50px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(46, 125, 50, 0.4);
            }
            70% {
                box-shadow: 0 0 0 20px rgba(46, 125, 50, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(46, 125, 50, 0);
            }
        }
        
        h1 {
            color: var(--cafe-oscuro);
            margin-bottom: 15px;
            font-size: 2em;
            font-weight: bold;
        }

        h2 {
            color: var(--cafe-medio);
            font-size: 1.3rem;
            margin-top: 25px;
            margin-bottom: 15px;
            border-bottom: 2px solid var(--amarillo);
            padding-bottom: 10px;
        }
        
        .order-number {
            background: var(--beige);
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-size: 1.2em;
            border-left: 4px solid var(--verde-esmeralda);
        }
        
        .order-number strong {
            color: var(--cafe-oscuro);
            font-size: 1.5em;
        }
        
        .info-text {
            color: var(--cafe-oscuro);
            margin: 15px 0;
            line-height: 1.6;
        }

        .info-box {
            background: var(--beige);
            border-left: 4px solid var(--verde-esmeralda);
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }

        .info-box strong {
            color: var(--cafe-oscuro);
        }

        .info-box p {
            margin: 8px 0;
        }
        
        .buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: 2px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--verde-esmeralda), var(--verde-claro));
            color: var(--blanco);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--cafe-oscuro), var(--cafe-medio));
        }
        
        .btn-secondary {
            background: var(--blanco);
            color: var(--cafe-oscuro);
            border: 2px solid var(--cafe-claro);
        }

        .btn-secondary:hover {
            background: var(--beige);
            border-color: var(--cafe-oscuro);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(93, 64, 55, 0.2);
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-top h1 {
            margin: 0;
        }

        .pedido-detalle {
            background: var(--gris-claro);
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            border-left: 4px solid var(--amarillo);
        }

        .pedido-items {
            margin: 20px 0;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--cafe-claro);
        }

        .item-row:last-child {
            border-bottom: none;
        }

        .item-info {
            flex: 1;
            text-align: left;
        }

        .item-name {
            font-weight: bold;
            color: var(--cafe-oscuro);
        }

        .item-precio {
            color: var(--verde-esmeralda);
            font-weight: bold;
        }

        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            border-left: 4px solid #ff9800;
            color: #856404;
            padding: 14px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .success-box {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-left: 4px solid var(--verde-esmeralda);
            color: #155724;
            padding: 14px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .estado-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin: 5px 0;
        }

        .estado-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .estado-verificado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-preparando {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-listo {
            background: #d4edda;
            color: #155724;
        }

        .estado-entregado {
            background: #c3e6cb;
            color: #155724;
        }

        .estado-cancelado {
            background: #f8d7da;
            color: #721c24;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid var(--cafe-claro);
            text-align: center;
            color: var(--cafe-medio);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="header-top">
            <h1>Mis Pedidos</h1>
            <div class="buttons">
                <a class="btn btn-secondary" href="carrito.php"><i class="fas fa-shopping-cart"></i> Volver al carrito</a>
                <a class="btn btn-secondary" href="menu.php"><i class="fas fa-utensils"></i> Volver al menú</a>
            </div>
        </div>

        <?php if ($pedido_id && !$order): ?>
            <div class="warning-box">
                <i class="fas fa-exclamation-circle"></i> Pedido #<?= str_pad($pedido_id, 6, '0', STR_PAD_LEFT) ?> no encontrado o no corresponde a tu usuario.
            </div>
        <?php endif; ?>

        <?php if ($order): ?>
            <div class="success-box">
                <i class="fas fa-check-circle"></i> ¡Pedido confirmado exitosamente!
            </div>

            <div class="order-number">
                <i class="fas fa-receipt"></i> Pedido #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?> - <?= date('d/m/Y H:i', strtotime($order['fecha_pedido'])) ?>
            </div>

            <div class="pedido-detalle">
                <h2>Detalles del Pedido</h2>
                <p><strong>Estado:</strong> <span class="estado-badge estado-<?= str_replace('_', '-', $order['estado']) ?>"><?= htmlspecialchars($order['estado_texto'] ?? ucfirst(str_replace('_', ' ', $order['estado']))) ?></span></p>
                <p><strong>Total:</strong> <span style="color: var(--verde-esmeralda); font-size: 1.3em; font-weight: bold;">$<?= number_format($order['total'], 0, ',', '.') ?></span></p>
                <p><strong>Método de Pago:</strong> <?= htmlspecialchars(ucfirst($order['metodo_pago'])) ?></p>
                <p><strong>Grado Destino:</strong> <?= htmlspecialchars($order['grado_destino'] ?? '-') ?></p>
                <?php if (!empty($order['direccion_entrega'])): ?>
                    <p><strong>Dirección:</strong> <?= htmlspecialchars($order['direccion_entrega']) ?></p>
                <?php endif; ?>
                <?php if (!empty($order['notas'])): ?>
                    <p><strong>Notas:</strong> <?= htmlspecialchars($order['notas']) ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($order['items'])): ?>
            <div>
                <h2>Productos</h2>
                <div class="pedido-items">
                    <?php foreach ($order['items'] as $item): ?>
                    <div class="item-row">
                        <div class="item-info">
                            <div class="item-name"><?= htmlspecialchars($item['nombre_producto']) ?></div>
                            <small>Cantidad: <?= $item['cantidad'] ?> x $<?= number_format($item['precio_unitario'], 0, ',', '.') ?></small>
                            <?php if (!empty($item['variedad'])): ?>
                            <div style="font-size: 0.9em; color: var(--cafe-medio);"><em><?= htmlspecialchars($item['variedad']) ?></em></div>
                            <?php endif; ?>
                        </div>
                        <div class="item-precio">$<?= number_format($item['cantidad'] * $item['precio_unitario'], 0, ',', '.') ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($order['comprobante'])): ?>
                <div style="margin-bottom:20px; background: var(--beige); border:1px solid var(--cafe-claro); border-left: 4px solid var(--amarillo); border-radius:8px; padding:14px;">
                    <h2 style="margin-top: 0; color: var(--cafe-oscuro);">Comprobante de Pago</h2>
                    <img src="<?= htmlspecialchars($order['comprobante']) ?>" alt="Comprobante" style="max-width:300px; max-height:300px; border-radius:8px; border:2px solid var(--cafe-claro);">

                </div>
            <?php endif; ?>

            <div style="margin-bottom:20px;">
                <div style="margin-bottom:8px;font-weight:bold;">Progreso del pedido</div>
                <div style="display:flex;justify-content:space-between;gap:10px;">
                    <?php $steps = ['pendiente_verificacion' => 'Pendiente', 'verificado' => 'Verificado', 'preparando' => 'Preparando', 'listo' => 'Listo', 'entregado' => 'Entregado']; ?>
                    <?php foreach ($steps as $stepKey => $stepLabel): ?>
                        <?php
                        $estadoActual = $order['estado'];
                        $indiceActual = array_search($estadoActual, array_keys($steps));
                        $indiceStep = array_search($stepKey, array_keys($steps));
                        $comentado = $indiceActual !== false && $indiceStep !== false && $indiceStep <= $indiceActual;
                        $color = $comentado ? '#4CAF50' : '#cccccc';
                        $textColor = $comentado ? '#333' : '#999';
                        ?>
                        <div style="flex:1;text-align:center;">
                            <div style="width:24px;height:24px;border-radius:50%;margin:0 auto; background:<?= $color ?>;"></div>
                            <small style="display:block;margin-top:6px; color:<?= $textColor ?>;"><?= htmlspecialchars($stepLabel) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($order['estado'] === 'cancelado'): ?>
                <div class="info-text" style="background:#f8d7da;color:#842029;border:1px solid #f5c2c7;border-radius:8px; margin-bottom:14px;">
                    <strong>Este pedido ha sido rechazado por el administrador.</strong>
                </div>
            <?php elseif ($order['estado'] === 'entregado'): ?>
                <div class="info-text" style="background:#d1e7dd;color:#0f5132;border:1px solid #badbcc;border-radius:8px; margin-bottom:14px;">
                    <strong>¡Pedido entregado con éxito! Gracias por tu compra.</strong>
                </div>
            <?php else: ?>
                <div class="info-text" style="background:#fff3cd;color:#664d03;border:1px solid #ffecb5;border-radius:8px; margin-bottom:14px;">
                    <strong><?= htmlspecialchars($order['estado_texto'] ?? 'Estado en proceso') ?>.</strong>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php if (empty($orders)): ?>
                <div class="info-box" style="border-left-color: var(--amarillo);">
                    <strong><i class="fas fa-info-circle"></i> No tienes pedidos registrados aún.</strong>
                    <p>Agrega productos y confirma un pedido desde el carrito.</p>
                </div>
            <?php else: ?>
                <h2>Historial de Pedidos</h2>
                <div style="overflow-x: auto;">
                    <table style="width:100%; border-collapse: collapse; background: var(--blanco); border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(93, 64, 55, 0.1);">
                        <thead style="background: var(--cafe-claro);">
                            <tr>
                                <th style="padding:12px; border-bottom:2px solid var(--cafe-oscuro); text-align:left; color: var(--cafe-oscuro);">Pedido</th>
                                <th style="padding:12px; border-bottom:2px solid var(--cafe-oscuro); text-align:left; color: var(--cafe-oscuro);">Fecha</th>
                                <th style="padding:12px; border-bottom:2px solid var(--cafe-oscuro); text-align:left; color: var(--cafe-oscuro);">Total</th>
                                <th style="padding:12px; border-bottom:2px solid var(--cafe-oscuro); text-align:center; color: var(--cafe-oscuro);">Estado</th>
                                <th style="padding:12px; border-bottom:2px solid var(--cafe-oscuro); text-align:center; color: var(--cafe-oscuro);">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                            <?php
                                $statusLabel = ucfirst(str_replace('_', ' ', $ord['estado']));
                                $estadoClases = [
                                    'pendiente_verificacion' => 'estado-pendiente',
                                    'verificado' => 'estado-verificado',
                                    'preparando' => 'estado-preparando',
                                    'listo' => 'estado-listo',
                                    'entregado' => 'estado-entregado',
                                    'cancelado' => 'estado-cancelado'
                                ];
                                $claseBadge = $estadoClases[$ord['estado']] ?? 'estado-pendiente';
                            ?>
                            <tr style="border-bottom: 1px solid var(--cafe-claro);">
                                <td style="padding:12px; font-weight: bold; color: var(--cafe-oscuro);">#<?= str_pad($ord['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                <td style="padding:12px;"><?= date('d/m/Y H:i', strtotime($ord['fecha_pedido'])) ?></td>
                                <td style="padding:12px; color: var(--verde-esmeralda); font-weight: bold;">$<?= number_format($ord['total'], 0, ',', '.') ?></td>
                                <td style="padding:12px; text-align:center;"><span class="estado-badge <?= $claseBadge ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                                <td style="padding:12px; text-align:center;"><a class="btn btn-primary" style="padding: 8px 16px; font-size: 0.9em;" href="pedido_exitoso.php?id=<?= $ord['id'] ?>"><i class="fas fa-eye"></i> Ver</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="buttons" style="margin-top:40px;">
            <a href="index.php" class="btn btn-secondary"><i class="fas fa-home"></i> Volver al inicio</a>
            <a href="menu.php" class="btn btn-primary"><i class="fas fa-shopping-bag"></i> Ir al menú</a>
        </div>

        <div class="footer">
            <p>&copy; 2026 Doña Pica's - Todos los derechos reservados</p>
        </div>
    </div>
</body>
</html>