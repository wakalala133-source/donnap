<?php
session_start();

// Verificar si el usuario está logueado
$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

// Nombre del usuario (solo si está logueado)
$nombreUsuario = $isLoggedIn ? ($_SESSION['nombre'] ?? 'Usuario') : '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doña Pica's - Tienda Virtual</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Colores para las categorías - ACTUALIZADO A 6 CATEGORÍAS */
        .category-item:nth-child(1) { border-color: #FF9800; }
        .category-item:nth-child(2) { border-color: #4CAF50; }
        .category-item:nth-child(3) { border-color: #FFEB3B; }
        .category-item:nth-child(4) { border-color: #2196F3; }
        .category-item:nth-child(5) { border-color: #9C27B0; }
        .category-item:nth-child(6) { border-color: #795548; }
        
        .category-item:nth-child(1):hover { background-color: #FF9800; border-color: #FF9800; color: white; }
        .category-item:nth-child(2):hover { background-color: #4CAF50; border-color: #4CAF50; color: white; }
        .category-item:nth-child(3):hover { background-color: #FFEB3B; border-color: #FFEB3B; color: #333; }
        .category-item:nth-child(4):hover { background-color: #2196F3; border-color: #2196F3; color: white; }
        .category-item:nth-child(5):hover { background-color: #9C27B0; border-color: #9C27B0; color: white; }
        .category-item:nth-child(6):hover { background-color: #795548; border-color: #795548; color: white; }
        
        .category-item:hover i {
            color: white !important;
        }
        
        /* Estilos para los iconos de categorías */
        .category-item:nth-child(1) i { color: #FF9800; }
        .category-item:nth-child(2) i { color: #4CAF50; }
        .category-item:nth-child(3) i { color: #FFEB3B; }
        .category-item:nth-child(4) i { color: #2196F3; }
        .category-item:nth-child(5) i { color: #9C27B0; }
        .category-item:nth-child(6) i { color: #795548; }

       /* === Botones auth en header (IGUAL QUE EN MENU.PHP) === */
.nav-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-btn {
    background: transparent;
    border: 1px solid #e0e0e0;
    border-radius: 10px;
    padding: 8px 10px;
    color: var(--cafe-oscuro);
    position: relative;
    text-decoration: none;
    display: inline-flex;
    gap: 6px;
    font-weight: 600;
}

.cart-btn span {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #d50000;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    color: white;
    font-size: 0.75rem;
    display: grid;
    place-items: center;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    border-radius: 8px;
    gap: 6px;
    text-decoration: none;
    padding: 9px 14px;
    box-shadow: 0 3px 10px rgba(0,0,0,.08);
}

.btn-login { 
    background: #ef6c00; 
    color: white; 
}

.btn-logout { 
    background: #c62828; 
    color: white; 
}

.user-greeting { 
    color: var(--cafe-oscuro); 
    font-weight: 700; 
}

        @media (max-width: 992px) {
            .auth-container {
                margin-left: auto;
                margin-right: 1rem;
            }
        }

        /* === ESTILOS PARA CATEGORÍAS EN UNA SOLA LÍNEA HORIZONTAL === */
        .categories-section {
            padding: 40px 0;
            overflow-x: auto; /* Permite scroll horizontal en pantallas muy pequeñas */
        }

        .categories-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 30px;
            color: #333;
            font-weight: 600;
        }

        .categories-container {
            display: flex;
            flex-direction: row;
            justify-content: center;
            align-items: stretch;
            gap: 30px;
            max-width: 1400px;
            margin: 0 auto 60px auto;
            padding: 0 20px;
            flex-wrap: wrap; /* Por si la pantalla es muy pequeña, se envuelven */
        }

        /* Para asegurar que siempre estén en línea en pantallas grandes */
        @media (min-width: 1200px) {
            .categories-container {
                flex-wrap: nowrap; /* Fuerza a que NO se envuelvan */
            }
        }

        .category-item {
            background: white;
            border: 3px solid;
            border-radius: 20px;
            padding: 40px 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            flex: 1 1 160px; /* Permite que crezcan pero mantienen un ancho base */
            min-width: 160px;
            max-width: 220px;
        }

        .category-item i {
            font-size: 4.5rem;
            margin-bottom: 20px;
            display: block;
        }

        .category-item span {
            font-size: 1.6rem;
            font-weight: 600;
            display: block;
        }

        /* === NUEVA SECCIÓN DE INFORMACIÓN MEJORADA === */
        .info-section {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9eef5 100%);
            padding: 60px 0;
            margin-top: 30px;
        }

        .info-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            border-top: 5px solid #2196F3;
        }

        .info-card:nth-child(1) { border-top-color: #FF9800; }
        .info-card:nth-child(2) { border-top-color: #4CAF50; }
        .info-card:nth-child(3) { border-top-color: #2196F3; }
        .info-card:nth-child(4) { border-top-color: #9C27B0; }
        .info-card:nth-child(5) { border-top-color: #FFEB3B; background: #ffffff; }
        .info-card:nth-child(6) { border-top-color: #FF5722; }

        .info-card:hover {
            transform: translateY(-5px);
        }

        .info-card h3 {
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 15px;
        }

        .info-card h3 i {
            color: inherit;
            font-size: 2rem;
        }

        .info-card:nth-child(1) h3 i { color: #FF9800; }
        .info-card:nth-child(2) h3 i { color: #4CAF50; }
        .info-card:nth-child(3) h3 i { color: #2196F3; }
        .info-card:nth-child(4) h3 i { color: #9C27B0; }
        .info-card:nth-child(5) h3 i { color: #FFEB3B; }
        .info-card:nth-child(6) h3 i { color: #FF5722; }

        .btn-whatsapp {
            margin-top: 18px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #FF9800 0%, #F44336 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 6px 14px rgba(255,152,0,0.35);
            transition: transform 0.23s ease, filter 0.23s ease, box-shadow 0.23s ease;
        }

        .btn-whatsapp:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
            box-shadow: 0 10px 18px rgba(109,76,65,0.45);
        }

        .info-card p {
            color: #555;
            line-height: 1.8;
            font-size: 1.1rem;
            text-align: justify;
        }

        .info-card ul {
            list-style: none;
            padding: 0;
        }

        .info-card ul li {
            color: #555;
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card ul li i {
            color: #ffe762;
            width: 25px;
            font-size: 1.2rem;
        }

        .tech-list {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 15px;
        }

        .tech-item {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .whatsapp-integration {
            background: #fff;
            color: #ffe762 !important;
            padding: 18px 22px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            box-shadow: 0 10px 22px rgba(0,0,0,.08);
            border: 1px solid #e0e0e0;
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
            margin-top: 15px;
            text-decoration: none;
        }

        .whatsapp-integration:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 26px rgba(0,0,0,.12);
            border-color: #d1d5db;
        }

        .whatsapp-integration i {
            font-size: 1.4rem;
            color: #25D366;
        }

        .whatsapp-integration span {
            display: inline-block;
            color: #1f2937;
        }

        .update-badge {
            background: #4CAF50;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            display: inline-block;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .categories-title {
                font-size: 2rem;
            }
            
            .categories-container {
                gap: 15px;
            }
            
            .category-item {
                padding: 25px 15px;
                min-width: 140px;
            }
            
            .category-item i {
                font-size: 3rem;
            }
            
            .category-item span {
                font-size: 1.3rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .info-card h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

    <?php include 'header_nav.php'; ?>

    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h2 class="main-title">¿Cómo quieres hoy tu pedido?</h2>
                <hr class="separator">
            </div>
        </div>
    </section>

    <section class="categories-section">
        <div class="container">
            <h3 class="categories-title">Entregas en Salón - Menú Disponible</h3>
            
            <div class="categories-container">
                <div class="category-item" onclick="location.href='menu.php#desayunos'">
                    <i class="fas fa-coffee"></i>
                    <span>Desayunos</span>
                </div>
                <div class="category-item" onclick="location.href='menu.php#almuerzos'">
                    <i class="fas fa-utensils"></i>
                    <span>Almuerzos</span>
                </div>
                <div class="category-item" onclick="location.href='menu.php#panaderia'">
                    <i class="fas fa-bread-slice"></i>
                    <span>Panadería</span>
                </div>
                <div class="category-item" onclick="location.href='menu.php#snacks'">
                    <i class="fas fa-cookie-bite"></i>
                    <span>Snacks</span>
                </div>
                <div class="category-item" onclick="location.href='menu.php#bebidas'">
                    <i class="fas fa-wine-bottle"></i>
                    <span>Bebidas</span>
                </div>
                <div class="category-item" onclick="location.href='menu.php#empaquetados'">
                    <i class="fas fa-box"></i>
                    <span>Paquetes</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN DE INFORMACIÓN MEJORADA -->
    <section class="info-section">
        <div class="info-container">
            <div class="info-grid">
                <!-- Sobre Doña Pica's -->
                <div class="info-card">
                    <h3><i class="fas fa-store-alt"></i> Sobre Doña Pica's</h3>
                    <p>Nuestra tienda virtual nace para mejorar la experiencia de compra de los estudiantes y familias del Colegio San Francisco de Asís, bajo la guía de Doña Diana. Buscamos agilizar los pedidos, reducir filas y mantener un inventario actualizado de los productos más solicitados.</p>
                </div>

                <!-- Misión -->
                <div class="info-card">
                    <h3><i class="fas fa-bullseye"></i> Misión</h3>
                    <p>Ofrecer a nuestros estudiantes y sus familias una experiencia de compra rápida, eficiente y confiable mediante una plataforma virtual que optimiza la gestión de la tienda escolar, garantiza la disponibilidad de productos y mejora la comunicación entre padres, alumnos y nuestra encargada, Doña Diana.</p>
                </div>

                <!-- Visión -->
                <div class="info-card">
                    <h3><i class="fas fa-eye"></i> Visión</h3>
                    <p>Ser un modelo de innovación en servicios escolares dentro del ámbito educativo, destacándonos por una gestión tecnológica eficiente, un servicio cercano y confiable, y un compromiso continuo con el bienestar de nuestros estudiantes.</p>
                </div>

                <!-- Objetivo General -->
                <div class="info-card">
                    <h3><i class="fas fa-clipboard-check"></i> Objetivo General</h3>
                    <p>Desarrollar una página web de compras y pedidos para la tienda de nuestra institución académica que permita a los estudiantes adquirir productos de manera ágil y organizada, reduciendo el desorden y las largas filas, optimizando el tiempo de compra y garantizando la disponibilidad de los alimentos más solicitados.</p>
                </div>

                <!-- Organización del Proyecto -->
                <div class="info-card">
                    <h3><i class="fas fa-users"></i> Organización del Proyecto</h3>
                    <ul>
                        <li><i class="fas fa-chart-line"></i> <strong>Mariana Vargas</strong> - Planificación y análisis</li>
                        <li><i class="fas fa-paint-brush"></i> <strong>Jhoiner Andrés & Ana Sofía Aldana</strong> - Diseño visual</li>
                        <li><i class="fas fa-code"></i> <strong>Geraldine Narváez</strong> - Programación y funcionalidad</li>
                    </ul>
                </div>

                <div class="info-card">
                    <h3><i class="fab fa-whatsapp"></i> WhatsApp para pedidos</h3>
                    <p>Comunícate con nosotros por WhatsApp para hacer tus pedidos rápidos. Recibirás respuesta directa y un seguimiento seguro de tu orden.</p>
                    <a href="https://wa.me/573145552865?text=Hola%20quiero%20hacer%20un%20pedido" target="_blank" class="btn-whatsapp" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp"></i>
                        Pedir por WhatsApp
                    </a>
                </div>

                    <p style="margin-top: 20px; color: #666;">
                        <i class="fas fa-calendar-alt"></i> Desarrollo desde Septiembre 2025<br>
                        <i class="fas fa-sync"></i> Última actualización: Marzo 2026
                    </p>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-section">
                    <h3>Doña Pica's</h3>
                    <p>Tienda virtual del Colegio San Francisco de Asís</p>
                    <p>Bajo la dirección de Doña Diana</p>
                   
                </div>
                
                <div class="footer-section">
                    <h3>Horarios</h3>
                    <ul>
                        <li>Lunes a Viernes</li>
                        <li>Descanso: 10:00-10:30</li>
                        <li>Almuerzo: 12:00-12:45</li>
                       
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contacto</h3>
                    <ul>
                        <li><i class="fas fa-user"></i> Doña Diana</li>
                        <li><i class="fas fa-phone"></i> +57 314 5552865</li>
                        <li><i class="fab fa-whatsapp"></i> +57 314 5552865</li>
                        <li><i class="fas fa-envelope"></i> donnapicascosfa1@gmail.com</li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Integrantes</h3>
                    <ul>
                        <li>Doña Diana</li>
                        <li>Jhoiner Andrés Isaza</li>
                        <li>Mariana Vargas López</li>
                        <li>Ana Sofía Aldana Olaya</li>
                        <li>Geraldine Narváez Mosquera</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>© 2025-2026 Doña Pica's - Colegio San Francisco de Asís</p>
                <p>Programa web desarrollado por estudiantes</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>