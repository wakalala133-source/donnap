CREATE DATABASE IF NOT EXISTS donna_picas;
USE donna_picas;

CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100)    NOT NULL,
    email       VARCHAR(120)    UNIQUE NOT NULL,
    grado       VARCHAR(20)     NOT NULL,
    genero      VARCHAR(30)     NOT NULL,
    rol         VARCHAR(20)     NOT NULL DEFAULT 'user',
    password    VARCHAR(255)    NOT NULL,   -- aquí va el hash
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Usar la base de datos existente
USE donna_picas;

-- Crear tabla de categorías (opcional pero recomendada)
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    icono VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar categorías
INSERT INTO categorias (nombre, icono) VALUES
('Comidas Rápidas', 'fa-hotdog'),
('Panadería', 'fa-bread-slice'),
('Frutas', 'fa-lemon'),
('Bebidas', 'fa-wine-bottle'),
('Snacks', 'fa-cookie-bite'),
('Dulces y Confites', 'fa-candy-cane'),
('Helados y Postres', 'fa-ice-cream'),
('Platos Fuertes', 'fa-drumstick-bite');

-- Crear tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    precio_grande DECIMAL(10,2) NULL,
    precio_pequena DECIMAL(10,2) NULL,
    imagen_url VARCHAR(255),
    tiene_variedades BOOLEAN DEFAULT FALSE,
    stock INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
);

-- Crear tabla de pedidos
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente', 'procesando', 'listo', 'entregado', 'cancelado') DEFAULT 'pendiente',
    metodo_pago ENUM('efectivo', 'transferencia', 'tarjeta') DEFAULT 'efectivo',
    direccion_entrega VARCHAR(255),
    grado_destino VARCHAR(20),
    notas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- Crear tabla de detalles del pedido
CREATE TABLE IF NOT EXISTS detalle_pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT,
    nombre_producto VARCHAR(100) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    variedad VARCHAR(50),
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
);

-- Crear tabla temporal para carrito (si quieres guardar carritos abandonados)
CREATE TABLE IF NOT EXISTS carritos_guardados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    datos_carrito TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS comprobante VARCHAR(255) NULL;

ALTER TABLE pedidos MODIFY COLUMN estado ENUM('pendiente_verificacion', 'verificado', 'preparando', 'listo', 'entregado', 'cancelado') DEFAULT 'pendiente_verificacion';

ALTER TABLE pedidos MODIFY COLUMN metodo_pago ENUM('efectivo', 'transferencia', 'tarjeta', 'nequi') DEFAULT 'efectivo';

CREATE TABLE IF NOT EXISTS mensajes_contacto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    tipo_usuario VARCHAR(50) NOT NULL,
    email VARCHAR(120) NOT NULL,
    asunto VARCHAR(150) NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

