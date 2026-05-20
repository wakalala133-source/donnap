<?php
session_start();
// menu.php - Versión con carrito funcional (solo se cambiaron los botones de agregar)
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doña Pica's - Menú Completo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="menu.css">
    <link rel="stylesheet" href="menu-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header principal -->
    <?php include 'header_nav.php'; ?>

    <!-- Mostrar error de stock si existe -->
    <?php if (isset($_SESSION['error_stock'])): ?>
        <div style="background: #ffebee; color: #c62828; padding: 15px; text-align: center; font-weight: bold; border-bottom: 3px solid #c62828;">
            <?php echo htmlspecialchars($_SESSION['error_stock']); unset($_SESSION['error_stock']); ?>
        </div>
    <?php endif; ?>

    <!-- Contenido Principal de la Página de Menú -->
    <main class="menu-page">
        <!-- Encabezado del Menú -->
        <section class="menu-hero">
            <div class="container">
                <h1>Nuestro Menú Completo</h1>
                <h3>Todos los productos disponibles en nuestra tienda escolar</h3>
            </div>
        </section>

        <?php
        require_once 'conexion.php';

        // Consultar categorías y productos dinámicamente
        $catRes = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre");
        $categorias = [];
        while ($fila = $catRes->fetch_assoc()) {
            $categorias[] = $fila;
        }

        $prodRes = $conn->query("SELECT p.*, c.nombre AS categoria_nombre FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.estado = 1 ORDER BY p.nombre ASC");
        $productos = [];
        while ($fila = $prodRes->fetch_assoc()) {
            $catName = $fila['categoria_nombre'] ?: 'Sin categoría';
            $productos[$catName][] = $fila;
        }

        // Categorías fijas según lo pedido, en orden preferido
        $fixedCategories = ['Comidas Rápidas', 'Panadería', 'Frutas', 'Bebidas', 'Dulces', 'Helados', 'Almuerzos'];

        // Mantener solo una pestaña 'Todas', y después las fijas + las categorías dinámicas adicionales
        $tabNames = ['Todas'];
        foreach ($fixedCategories as $cat) {
            if (!in_array($cat, $tabNames, true)) {
                $tabNames[] = $cat;
            }
        }

        foreach (array_keys($productos) as $cat) {
            $catNormalized = trim($cat);
            if (mb_strtolower($catNormalized) === 'todas') {
                continue;
            }
            if (!in_array($catNormalized, $tabNames, true)) {
                $tabNames[] = $catNormalized;
            }
        }

        // Garantizar que cada categoría mínima existe como arreglo
        foreach ($fixedCategories as $c) {
            if (!array_key_exists($c, $productos)) {
                $productos[$c] = [];
            }
        }
        ?>

        <section class="categories-tabs">
            <div class="tabs-container">
                <div class="tabs-nav" id="categoryTabs">
                    <?php $first = true; ?>
                    <button class="tab-btn <?php echo $first ? 'active' : ''; ?>" data-category="all">Todas</button>
                    <?php $first = false; ?>
                    <?php foreach ($tabNames as $catName): ?>
                        <?php if (mb_strtolower(trim($catName)) === 'todas') continue; ?>
                        <button class="tab-btn" data-category="<?php echo htmlspecialchars(str_replace(' ', '-', mb_strtolower(trim($catName)))); ?>"><?php echo htmlspecialchars(trim($catName)); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <div class="container">
            <!-- Productos dinámicos por categoría -->
            <section class="category-section active" data-category="all">
                <h2 class="category-title"><i class="fas fa-clipboard-list"></i> Todos los productos</h2>
                <div class="products-grid">
                    <?php if (empty($productos)): ?>
                        <div style="padding:20px; background:#fff; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08);">No hay productos registrados aún.</div>
                    <?php else: ?>
                        <?php foreach ($productos as $catName => $items): ?>
                            <?php foreach ($items as $producto): ?>
                                <?php $agotado = (intval($producto['stock'] ?? 0) === 0); ?>
                                <div class="product-card" data-category="<?php echo htmlspecialchars(str_replace(' ', '-', strtolower($catName))); ?>" style="<?php echo $agotado ? 'opacity: 0.6;' : ''; ?>">
                                    <div class="product-image-container" style="position: relative;">
                                        <img src="<?php echo !empty($producto['imagen_url']) ? htmlspecialchars($producto['imagen_url']) : 'https://via.placeholder.com/320x210?text=Sin+imagen'; ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" class="product-image">
                                        <?php if ($agotado): ?>
                                            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; border-radius: 8px;"><span style="color: white; font-weight: bold; font-size: 1.2rem; text-shadow: 0 2px 4px rgba(0,0,0,0.8);">AGOTADO</span></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                                        <p class="product-description"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                                        <div style="font-size: 0.85rem; color: #666; margin: 6px 0;">Stock: <strong><?php echo intval($producto['stock'] ?? 0); ?></strong></div>
                                        <div class="product-meta">
                                            <div class="product-price">
                                                <?php
                                                if (!empty($producto['precio_grande']) && !empty($producto['precio_pequena'])) {
                                                    echo 'Grande $'.number_format($producto['precio_grande'],0,',','.').' / Pequeña $'.number_format($producto['precio_pequena'],0,',','.');
                                                } else {
                                                    echo '$'.number_format($producto['precio'],0,',','.');
                                                }
                                                ?>
                                            </div>
                                            <?php if ($agotado): ?>
                                                <button class="add-to-cart-btn" disabled style="background: #ccc; cursor: not-allowed;"><i class="fas fa-ban"></i> Agotado</button>
                                            <?php else: ?>
                                                <a href="agregar.php?id=<?php echo intval($producto['id']); ?>" class="add-to-cart-btn"><i class="fas fa-cart-plus"></i> Agregar</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <script>
            const tabButtons = document.querySelectorAll('.tab-btn');
            const productCards = document.querySelectorAll('.product-card');

            tabButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const cat = btn.getAttribute('data-category');

                    tabButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    productCards.forEach(card => {
                        if (cat === 'all') {
                            card.style.display = 'grid';
                        } else {
                            card.style.display = card.getAttribute('data-category') === cat ? 'grid' : 'none';
                        }
                    });
                });
            });
        </script>

    </main>
</body>
</html>
