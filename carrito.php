<?php
session_start();

require_once 'conexion.php';

// Obtener stock de cada producto en el carrito
$stocks = [];
if (!empty($_SESSION['carrito'])) {
    $ids = array_keys($_SESSION['carrito']);
    $idsList = implode(',', array_map('intval', $ids));
    $result = $conn->query("SELECT id, stock FROM productos WHERE id IN ($idsList)");
    while ($row = $result->fetch_assoc()) {
        $stocks[$row['id']] = intval($row['stock']);
    }
}

$total = 0;
$total_items = 0;
$hay_productos = !empty($_SESSION['carrito'] ?? []);

if ($hay_productos) {
    foreach ($_SESSION['carrito'] as $item) {
        $total += $item['precio'] * $item['cantidad'];
        $total_items += intval($item['cantidad']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito - Doña Pica's</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <link rel="stylesheet" href="styles.css">   <!-- reutilizamos tu css principal -->
    <style>
        .cart-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .cart-table th,
        .cart-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .cart-table th {
            background: var(--verde-esmeralda);
            color: white;
            font-weight: bold;
        }
        .cart-total {
            font-size: 1.4rem;
            text-align: right;
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
        }
        .btn-primary    { background: var(--verde-esmeralda); color: white; }
        .btn-danger     { background: #dc3545; color: white; }
        .btn-success    { background: #28a745; color: white; }
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            color: #666;
            font-size: 1.3rem;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1.7fr 0.9fr;
            gap: 18px;
        }

        .cart-card {
            display: grid;
            grid-template-columns: 120px 1fr auto;
            gap: 16px;
            align-items: center;
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,.05);
            margin-bottom: 12px;
        }

        .cart-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }

        .cart-card-info h2 {
            margin: 0 0 6px;
            font-size: 1.1rem;
        }

        .cart-card-info p {
            margin: 0 0 10px;
            color: #555;
            font-size: 0.92rem;
        }

        .cart-qty {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #333;
            font-weight: 600;
        }

        .cart-card-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }

        .cart-action-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
        }

        .cart-action-group .btn {
            padding: 8px 12px;
            font-size: 0.9rem;
        }

        .cart-subtotal {
            font-weight: 800;
            color: #d35400;
        }

        .cart-summary {
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 14px;
            padding: 18px;
            box-shadow: 0 8px 20px rgba(0,0,0,.06);
        }

        .cart-summary h2 {
            margin: 0 0 14px;
        }

        .summary-total {
            font-size: 2rem;
            color: #ff6b00;
            font-weight: 700;
            margin: 14px 0;
        }

        .summary-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .summary-actions .btn {
            width: 100%;
            text-align: center;
        }

        @media (max-width: 1000px) {
            .cart-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'header_nav.php'; ?>

    <div class="cart-container">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
            <h1 style="font-size:2.7rem; margin:0;">Tu Pedido</h1>
            <a href="menu.php" class="btn btn-primary" style="padding:10px 18px; font-size:0.95rem;"><i class="fas fa-arrow-left"></i> Seguir comprando</a>
        </div>

        <?php if (!$hay_productos): ?>
            <div class="empty-cart">
                <p>Tu carrito está vacío</p>
                <br>
                <a href="menu.php" class="btn btn-primary">Ver el menú</a>
            </div>
        <?php else: ?>

            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($_SESSION['carrito'] as $id => $item): ?>
                        <?php 
                        $stockDisponible = isset($stocks[$id]) ? $stocks[$id] : 0;
                        $cantidadActual = intval($item['cantidad']);
                        $puedeAgregar = $cantidadActual < $stockDisponible;
                        ?>
                        <div class="cart-card">
                            <div class="cart-card-img">
                                <?php if (!empty($item['imagen'])): ?>
                                    <img src="<?= htmlspecialchars($item['imagen']) ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80" alt="Producto">
                                <?php endif; ?>
                            </div>
                            <div class="cart-card-info">
                                <h2><?= htmlspecialchars($item['nombre']) ?></h2>
                                <p><?= htmlspecialchars($item['descripcion'] ?? 'Sin descripción') ?></p>
                                <div class="cart-qty">
                                    <span>Cantidad: <?= $item['cantidad'] ?> / Stock: <?= $stockDisponible ?></span>
                                    <span>Precio: $<?= number_format($item['precio']) ?></span>
                                </div>
                            </div>
                            <div class="cart-card-actions">
                                <div class="cart-action-group">
                                    <?php if ($puedeAgregar): ?>
                                        <a href="agregar.php?id=<?= $id ?>" class="btn btn-success"><i class="fas fa-plus"></i> Agregar</a>
                                    <?php else: ?>
                                        <span class="btn" style="background: #ccc; color: #666; cursor: not-allowed;"><i class="fas fa-ban"></i> Sin stock</span>
                                    <?php endif; ?>
                                    <a href="eliminar.php?id=<?= $id ?>" class="btn btn-danger"><i class="fas fa-minus"></i> Quitar</a>
                                </div>
                                <span class="cart-subtotal">$<?= number_format($item['precio'] * $item['cantidad']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <aside class="cart-summary">
                    <h2>Resumen</h2>
                    <p>Items: <?= $total_items ?></p>
                    <p>Productos distintos: <?= count($_SESSION['carrito']) ?></p>
                    <div class="summary-total">$<?= number_format($total) ?></div>
                    <div class="summary-actions">
                        <a href="procesar_pedido.php" class="btn btn-success">Proceder al Pago</a>
                        <a href="index.php" class="btn btn-secondary">Volver al inicio</a>
                    </div>
                </aside>
            </div>

        <?php endif; ?>
    </div>
</body>
</html>
</html>