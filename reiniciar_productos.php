<?php
/**
 * Script para insertar productos base la primera vez.
 */

$categoriasNecesarias = [
    'Comidas Rápidas',
    'Panadería',
    'Frutas',
    'Bebidas',
    'Dulces',
    'Helados',
    'Almuerzos'
];

foreach ($categoriasNecesarias as $nombreCategoria) {
    $stmtCat = $conn->prepare("SELECT id FROM categorias WHERE nombre = ?");
    if ($stmtCat) {
        $stmtCat->bind_param('s', $nombreCategoria);
        $stmtCat->execute();
        $resultCat = $stmtCat->get_result();
        if ($resultCat && $resultCat->num_rows === 0) {
            $insertCat = $conn->prepare("INSERT INTO categorias (nombre) VALUES (?)");
            if ($insertCat) {
                $insertCat->bind_param('s', $nombreCategoria);
                $insertCat->execute();
                $insertCat->close();
            }
        }
        $stmtCat->close();
    }
}

$productosCountResult = $conn->query("SELECT COUNT(*) AS total FROM productos");
$productosCount = 0;
if ($productosCountResult) {
    $row = $productosCountResult->fetch_assoc();
    $productosCount = intval($row['total'] ?? 0);
}

if ($productosCount > 0) {
    return;
}

$productosNuevos = [
    ['nombre' => 'Salchipapa', 'categoria' => 'Comidas Rápidas', 'descripcion' => 'Salchipapa deliciosa - disponible en tamaños grande y pequeño', 'precio' => 4000, 'precio_grande' => 5000, 'precio_pequena' => 3000, 'imagen' => 'https://i.pinimg.com/736x/fa/43/4c/fa434c3551db83b745097736b9527146.jpg'],
    ['nombre' => 'Empanadas', 'categoria' => 'Comidas Rápidas', 'descripcion' => 'Empanadas crujientes recién hechas', 'precio' => 2500, 'imagen' => 'https://i.pinimg.com/736x/cd/e4/b4/cde4b4ca4ee909e3d09ef0297886289b.jpg'],
    ['nombre' => 'Perrito caliente', 'categoria' => 'Comidas Rápidas', 'descripcion' => 'Perrito caliente con toppings', 'precio' => 3500, 'imagen' => 'https://i.pinimg.com/736x/a8/60/fa/a860fa6c6bdfeeac513a6dffdae689e9.jpg'],
    ['nombre' => 'Hamburguesas', 'categoria' => 'Comidas Rápidas', 'descripcion' => 'Hamburguesas jugosas y deliciosas', 'precio' => 5000, 'imagen' => 'https://i.pinimg.com/736x/11/19/e0/1119e0f15587a8938cc22c7760f6fb37.jpg'],
    ['nombre' => 'Buñuelos', 'categoria' => 'Comidas Rápidas', 'descripcion' => 'Buñuelos esponjosos y deliciosos', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/736x/f0/bd/d4/f0bdd4a20129e0a2e406ae5f159b3913.jpg'],
    ['nombre' => 'Pandebono', 'categoria' => 'Panadería', 'descripcion' => 'Pandebono fresco y delicioso', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/736x/5c/a7/0c/5ca70ceb0e2e389d7f54acfa6c9cda2b.jpg'],
    ['nombre' => 'Pizza - porción', 'categoria' => 'Panadería', 'descripcion' => 'Pizza por porción', 'precio' => 4000, 'imagen' => 'https://i.pinimg.com/736x/40/c4/eb/40c4eb992b3d79cd0672d5466f1095fa.jpg'],
    ['nombre' => 'Pastel de pollo', 'categoria' => 'Panadería', 'descripcion' => 'Pastel de pollo jugoso y sabroso', 'precio' => 3000, 'imagen' => 'https://i.pinimg.com/736x/41/d5/e1/41d5e1a31e243b2726510c7c835d21ad.jpg'],
    ['nombre' => 'Panzerotti', 'categoria' => 'Panadería', 'descripcion' => 'Panzerotti crujiente', 'precio' => 2500, 'imagen' => 'https://i.pinimg.com/736x/17/7e/ba/177eba78528682992ab9fb4fec73aa2d.jpg'],
    ['nombre' => 'Mini donas', 'categoria' => 'Panadería', 'descripcion' => 'Mini donas dulces y esponjosas', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/736x/aa/5c/b4/aa5cb493fbf70dc6ce46ba6bc1426560.jpg'],
    ['nombre' => 'Fresas', 'categoria' => 'Frutas', 'descripcion' => 'Fresas frescas de temporada', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/1200x/31/09/95/3109956164c36b3231d710349e6de1c2.jpg'],
    ['nombre' => 'Banano', 'categoria' => 'Frutas', 'descripcion' => 'Banano fresco y nutritivo', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/736x/8e/21/6d/8e216d1ea6176e8cdcff2a2723bef3b0.jpg'],
    ['nombre' => 'Mango', 'categoria' => 'Frutas', 'descripcion' => 'Mango maduro y dulce', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/736x/ae/93/41/ae9341bf8ebfa7326fa39bc3f843b82c.jpg'],
    ['nombre' => 'Mango Biche', 'categoria' => 'Frutas', 'descripcion' => 'Mango verde biche', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/1200x/2e/72/78/2e727820ffa9a313fae7092d8418c2fb.jpg'],
    ['nombre' => 'Milo en caja', 'categoria' => 'Bebidas', 'descripcion' => 'Milo chocolate nutritivo', 'precio' => 2500, 'imagen' => 'https://i.pinimg.com/736x/07/4e/e3/074ee3cefb1b04e61f0f6fc26240c40e.jpg'],
    ['nombre' => 'Agua normal', 'categoria' => 'Bebidas', 'descripcion' => 'Agua fresca - disponible en tamaños pequeño, mediano y grande', 'precio' => 1000, 'precio_grande' => 1500, 'precio_pequena' => 800, 'imagen' => 'https://i.pinimg.com/736x/00/98/c9/0098c9bf01e536ac6e3163c8f360b8fc.jpg'],
    ['nombre' => 'Jugo hit - caja/tarro', 'categoria' => 'Bebidas', 'descripcion' => 'Jugo Hit refrescante en caja o tarro', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/736x/81/a3/ce/81a3cef699705470a6241ddef54582bb.jpg'],
    ['nombre' => 'Granizados de fruta', 'categoria' => 'Bebidas', 'descripcion' => 'Granizados frescos de diferentes frutas', 'precio' => 3000, 'imagen' => ''],
    ['nombre' => 'Gaseosas postobon', 'categoria' => 'Bebidas', 'descripcion' => 'Gaseosa Postobon fría', 'precio' => 2500, 'imagen' => 'https://i.pinimg.com/736x/ca/58/94/ca5894725be25b44c4578bf502959471.jpg'],
    ['nombre' => 'Big cola', 'categoria' => 'Bebidas', 'descripcion' => 'Big Cola refrescante', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/736x/e2/35/94/e235948f83410ef04d7ea782fc42b119.jpg'],
    ['nombre' => 'Chocorramo', 'categoria' => 'Dulces', 'descripcion' => 'Galleta Chocorramo deliciosa', 'precio' => 2000, 'imagen' => 'https://i.pinimg.com/1200x/59/e5/26/59e5262aa9d9fe828864350b7e8bf970.jpg'],
    ['nombre' => 'Gomitas', 'categoria' => 'Dulces', 'descripcion' => 'Gomitas dulces y coloridas', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/736x/99/2f/df/992fdf98cf43b3260f66d3665ec7f974.jpg'],
    ['nombre' => 'Nucitas', 'categoria' => 'Dulces', 'descripcion' => 'Nucitas crujientes de chocolate', 'precio' => 1000, 'imagen' => 'https://i.pinimg.com/736x/10/03/4e/10034e992c9313fe38d809b9b40e8509.jpg'],
    ['nombre' => 'Bombones', 'categoria' => 'Dulces', 'descripcion' => 'Bombones dulces y suaves', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/1200x/7f/d1/8b/7fd18b456f9305a52b8542aae7eb5fce.jpg'],
    ['nombre' => 'Chocolatinas jet', 'categoria' => 'Dulces', 'descripcion' => 'Chocolatina Jet deliciosa', 'precio' => 1000, 'imagen' => 'https://i.pinimg.com/736x/67/87/d7/6787d78af89c9ab112987c48e3c7ef3e.jpg'],
    ['nombre' => 'Helado artesanal', 'categoria' => 'Helados', 'descripcion' => 'Helado artesanal delicioso', 'precio' => 4000, 'imagen' => 'https://i.pinimg.com/1200x/4d/44/48/4d44487c46bfe00cd92096bb63c111eb.jpg'],
    ['nombre' => 'Paletas de agua', 'categoria' => 'Helados', 'descripcion' => 'Paletas de agua refrescantes', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/736x/4c/73/8e/4c738e930592b2001b8f9deb479aa385.jpg'],
    ['nombre' => 'Chococono', 'categoria' => 'Helados', 'descripcion' => 'Chococono suave de chocolate', 'precio' => 1500, 'imagen' => 'https://i.pinimg.com/736x/e1/2c/5f/e12c5f21cbee53084e729786d1cac4f1.jpg'],
    ['nombre' => 'Arroz con pollo', 'categoria' => 'Almuerzos', 'descripcion' => 'Arroz con pollo sabroso', 'precio' => 8000, 'imagen' => 'https://i.pinimg.com/736x/6a/fe/01/6afe01e442814f1011c473d4a6c7f527.jpg'],
    ['nombre' => 'Arroz chino', 'categoria' => 'Almuerzos', 'descripcion' => 'Arroz chino delicioso', 'precio' => 7000, 'imagen' => 'https://i.pinimg.com/736x/bc/1d/45/bc1d45e3248fd86abf6929122ba0ccf1.jpg'],
    ['nombre' => 'Costilla', 'categoria' => 'Almuerzos', 'descripcion' => 'Costilla tierna y jugosa', 'precio' => 9000, 'imagen' => 'https://i.pinimg.com/736x/25/34/0c/25340c8b801e201fa469e01ef868d14e.jpg'],
    ['nombre' => 'Espagueti', 'categoria' => 'Almuerzos', 'descripcion' => 'Espagueti con salsa deliciosa', 'precio' => 6000, 'imagen' => 'https://i.pinimg.com/736x/3c/fa/6c/3cfa6c9867fe6db9fe34af3a7142d190.jpg'],
    ['nombre' => 'Gorden blue', 'categoria' => 'Almuerzos', 'descripcion' => 'Pechuga rellena de jamón y queso', 'precio' => 7000, 'imagen' => 'https://i.pinimg.com/736x/62/bb/f7/62bbf7980daf0ae45d70377a95cf019e.jpg'],
];

$categorias = [];
$catResult = $conn->query("SELECT id, nombre FROM categorias");
if ($catResult) {
    while ($row = $catResult->fetch_assoc()) {
        $categorias[mb_strtolower($row['nombre'])] = $row['id'];
    }
}

foreach ($productosNuevos as $prod) {
    $catKey = mb_strtolower($prod['categoria']);
    $catId = $categorias[$catKey] ?? 1;
    $precioGrande = $prod['precio_grande'] ?? null;
    $precioPequena = $prod['precio_pequena'] ?? null;
    $stmt = $conn->prepare("INSERT INTO productos (categoria_id, nombre, descripcion, precio, precio_grande, precio_pequena, imagen_url, estado, stock) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 15)");
    if ($stmt) {
        $stmt->bind_param('issddds', $catId, $prod['nombre'], $prod['descripcion'], $prod['precio'], $precioGrande, $precioPequena, $prod['imagen']);
        $stmt->execute();
        $stmt->close();
    }
}
?>
