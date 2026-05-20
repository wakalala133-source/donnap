<?php
// about.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doña Pica's - Sobre Nosotros</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<link rel="stylesheet" href="menu.css">
<link rel="stylesheet" href="about.css">    
    <!-- ESTILO DIRECTO PARA PROBAR -->
 
    <!-- FIN ESTILO DIRECTO -->
    
</head>
<body>

    <?php include 'header_nav.php'; ?>

    <main>
        <section class="hero">
            <div class="container">
                <h1>Nuestra Historia</h1>
            </div>
        </section>

        <section class="container story-section">
            <div class="story-grid">
                <div class="story-card">
                    <h3>La idea</h3>
                    <p>El proyecto nació en 2024 con alumnos de informática y administración, con el objetivo de digitalizar la cooperativa escolar y reducir filas en recreos.</p>
                </div>
                <div class="story-card">
                    <h3>El equipo</h3>
                    <p>Además de los desarrolladores, trabaja el personal de la cocina, la encargada Doña Diana y tutores del Colegio San Francisco de Asís.</p>
                </div>
                <div class="story-card">
                    <h3>El impacto</h3>
                    <p>Menos espera, menos desperdicio y más productos frescos disponibles gracias a inventarios actualizados en tiempo real.</p>
                </div>
                <div class="story-card">
                    <h3>Lo que ofrecemos</h3>
                    <p>Bebidas calientes, snacks artesanales, opciones saludables y promociones escolares en cada recreo.</p>
                </div>
            </div>
        </section>

        <section class="container mission-section">
            <h2 class="section-title">Misión y Visión</h2>
            <div class="values">
                <div class="value-card">
                    <i class="fas fa-bullseye"></i>
                    <h3>Misión</h3>
                    <p>Crear un entorno digital integrado que optimice la gestión de la cafetería escolar, garantice disponibilidad de productos y ofrezca a la comunidad educativa una experiencia de compra segura, ágil e inclusiva.</p>
                    <p>Promovemos hábitos de consumo responsables, herramientas de pedidos inteligentes y el trabajo en equipo para el crecimiento sostenible del proyecto.</p>
                </div>
                <div class="value-card">
                    <i class="fas fa-eye"></i>
                    <h3>Visión</h3>
                    <p>Convertirnos, en el mediano plazo, en referencia educativa regional de innovaciones en servicio de alimentos escolares.</p>
                    <p>Seremos reconocidos por nuestra plataforma confiable, accesible desde cualquier dispositivo y con procesos transparentes que apoyen la formación digital de estudiantes y docentes.</p>
                </div>
            </div>
        </section>

        <section class="container team-section">
            <h2 class="section-title">Nuestro Equipo</h2>
            <div class="team-grid">
                <div class="team-card featured">
                    <i class="fas fa-user-tie"></i>
                    <h3>Doña Diana</h3>
                    <p>Encargada de Tienda</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Jhoiner Andrés Isaza</h3>
                    <p>Diseñador</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Mariana Vargas Lopez</h3>
                    <p>Analista</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Ana Sofía Aldana Olaya</h3>
                    <p>Diseñadora</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Geraldine Narváez Mosquera</h3>
                    <p>Programadora</p>
                </div>
            </div>
        </section>

        <section class="container objectives-section">
            <h2 class="section-title">Objetivos del Proyecto</h2>
            <div class="objectives-card">
                <p>Este proyecto persigue objetivos clave que combinan impacto operativo, educativo y social:</p>
                <ul class="check-list">
                    <li>Eliminar filas y aglomeraciones para ofrecer un flujo continuo de atención en los períodos de mayor demanda.</li>
                    <li>Reducir tiempos de transacción y aumentar capacidad de atención en un 30% durante recreos.</li>
                    <li>Implementar controles de stock automatizados que permitan reportes diarios y eviten pérdida de inventario.</li>
                    <li>Diseñar una plataforma accesible desde cualquier dispositivo que promueva la independencia tecnológica de los estudiantes.</li>
                    <li>Generar indicadores para evaluar satisfacción del usuario, calidad de productos y eficiencia logística.</li>
                </ul>
            </div>
        </section>

        <section class="container project-section">
            <h2 class="section-title">Proyectos y Logros</h2>
            <div class="project-grid">
                <article class="project-card">
                    <h3>Integración de inventario</h3>
                    <p>Desarrollamos sistema de stock con alertas automáticas y reporte diario para la administración de la cooperativa.</p>
                </article>
                <article class="project-card">
                    <h3>Escaneo rápido</h3>
                    <p>Implementamos código QR para pedidos previos y entregas express en recreo, con reducción de espera del 45%.</p>
                </article>
                <article class="project-card">
                    <h3>Feedback en tiempo real</h3>
                    <p>Creamos encuestas breves post-compra y panel de satisfacción que se reflejan en mejoras semanales.</p>
                </article>
            </div>
        </section>

        <section class="container about-features">
            <h2 class="section-title">¿Por qué Doña Pica's?</h2>
            <div class="feature-grid">
                <article class="feature-card">
                    <i class="fas fa-mug-hot"></i>
                    <h3>Sabor casero</h3>
                    <p>Productos elaborados con recetas de la cooperativa, sabores reconocidos y preparación fresca en cada pedido.</p>
                </article>
                <article class="feature-card">
                    <i class="fas fa-clock"></i>
                    <h3>Atención rápida</h3>
                    <p>Pedidos listos en minutos para que los estudiantes disfruten más tiempo en clase y recreo.</p>
                </article>
                <article class="feature-card">
                    <i class="fas fa-leaf"></i>
                    <h3>Opciones saludables</h3>
                    <p>Snacks y bebidas balanceadas, con alternativas para quienes buscan alimentación nutritiva.</p>
                </article>
                <article class="feature-card">
                    <i class="fas fa-hands-helping"></i>
                    <h3>Apoyo estudiantil</h3>
                    <p>Proyecto made in San Francisco de Asís: aprendemos tecnología y ética mientras prestamos un servicio real.</p>
                </article>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-section">
                    <h3>Doña Pica's</h3>
                    <p>Tienda virtual del Colegio San Francisco de Asís</p>
                    <p>Bajo la dirección de Doña Diana</p>
                    <div class="social-icons">
                        <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Horarios</h3>
                    <ul>
                        <li>Lunes a Viernes</li>
                        <li>Desayunos: 10:00-10:30</li>
                        <li>Almuerzos: 12:00-12:45</li>
                        <li>Snacks: Todos los recreos</li>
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
                        <li>Jhoiner Andrés Isaza</li>
                        <li>Mariana Vargas Lopez</li>
                        <li>Ana Sofía Aldana Olaya</li>
                        <li>Geraldine Narváez Mosquera</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>© 2025 Doña Pica's - Colegio San Francisco de Asís</p>
                <p>Proyecto académico desarrollado por estudiantes</p>
            </div>
        </div>
    </footer>

    <script>
        // Menú hamburguesa (copiado del menú)
        document.addEventListener('DOMContentLoaded', () => {
            const menuToggle = document.getElementById('menuToggle');
            const mainNav = document.getElementById('mainNav');
            
            if (menuToggle && mainNav) {
                menuToggle.addEventListener('click', () => {
                    mainNav.classList.toggle('active');
                });
            }
        });
    </script>

</body>
</html>