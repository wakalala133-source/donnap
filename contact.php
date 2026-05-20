<?php
// contact.php
include 'conexion.php';

$mensaje_exito = '';
$mensaje_error = '';
$nombre = '';
$tipo_usuario = '';
$email = '';
$asunto = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo_usuario = trim($_POST['tipo_usuario'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $asunto = trim($_POST['asunto'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre === '' || $tipo_usuario === '' || $email === '' || $asunto === '' || $mensaje === '') {
        $mensaje_error = 'Por favor completa todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje_error = 'El correo electrónico no es válido.';
    } else {
        $stmt = $conn->prepare('INSERT INTO mensajes_contacto (nombre, tipo_usuario, email, asunto, mensaje) VALUES (?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssss', $nombre, $tipo_usuario, $email, $asunto, $mensaje);
            if ($stmt->execute()) {
                $mensaje_exito = 'Gracias por tu mensaje. Lo recibimos correctamente.';
                $nombre = '';
                $tipo_usuario = '';
                $email = '';
                $asunto = '';
                $mensaje = '';
            } else {
                $mensaje_error = 'No se pudo enviar tu mensaje. Vuelve a intentarlo.';
            }
            $stmt->close();
        } else {
            $mensaje_error = 'Error interno al preparar la consulta.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doña Pica's - Contacto</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="contact.css">
    <link rel="stylesheet" href="menu.css">
    <style>
        .form-message {
            margin: 1rem 0;
            padding: 1rem;
            border-radius: 10px;
            font-weight: 600;
        }
        .form-message.success {
            background: #e6f4ea;
            color: #2c6f3b;
            border: 1px solid #90c99b;
        }
        .form-message.error {
            background: #f9e6e6;
            color: #8a1515;
            border: 1px solid #d89b9b;
        }
    </style>
    
</head>
<body>

    <?php include 'header_nav.php'; ?>

    <main>
        <section class="hero">
            <div class="container">
                <h1>Contáctanos</h1>
                <h3>¿Tienes preguntas o necesitas ayuda con tu pedido? Estamos aquí para ayudarte</h3>
            </div>
        </section>

        <section class="container" style="padding: 3rem 1rem;">
            <div class="contact-grid">
                <div class="contact-card">
                    <h2 class="section-title">Información de Contacto</h2>

                    <div class="contact-item">
                        <i class="fas fa-user"></i>
                        <div>
                            <h3>Encargada</h3>
                            <p>Doña Diana</p>
                        </div>
                    </div>

                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h3>Teléfono</h3>
                            <p>+57 314 555 2865</p>
                        </div>
                    </div>

                    <style>
.btn-whatsapp {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.95rem 1.4rem;
    border-radius: 30px;
    background: #25D366;
    color: #ffffff;
    font-weight: 700;
    text-decoration: none;
    border: 2px solid transparent;
    transition: all 0.25s ease;
    box-shadow: 0 10px 18px rgba(37, 211, 102, 0.18);
}

.btn-whatsapp:hover {
    background: #1ebe5d;
    border-color: #1ebe5d;
    transform: translateY(-2px);
    color: #ffffff;
}

.btn-whatsapp i {
    margin-right: 0.6rem;
    font-size: 1.05rem;
}
</style>

<div class="contact-item">
    <i class="fab fa-whatsapp"></i>
    
    <div class="contact-text">
        <h3>WhatsApp</h3>
        
        <a href="https://wa.me/573145552865?text=Hola%20quiero%20hacer%20un%20pedido" 
           target="_blank" 
           rel="noopener noreferrer"
           class="btn-whatsapp">
           
           Pedidos por WhatsApp
           
        </a>
    </div>
</div>



                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h3>Horarios de Atención</h3>
                            <p>Lunes a Viernes: 7:00 AM - 3:00 PM</p>
                            <p>Desayunos: 10:00-10:30</p>
                            <p>Almuerzos: 12:00-12:45</p>
                        </div>
                    </div>

                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h3>Ubicación</h3>
                            <p>Colegio San Francisco de Asís</p>
                            <p>Calle 52 # 14-40, Barrio Villa Colombia, Cali</p>
                        </div>
                    </div>
                </div>

                <div class="contact-card">
                    <h2 class="section-title">Envíanos un Mensaje</h2>

                    <?php if ($mensaje_exito): ?>
                        <div class="form-message success"><?php echo $mensaje_exito; ?></div>
                    <?php elseif ($mensaje_error): ?>
                        <div class="form-message error"><?php echo $mensaje_error; ?></div>
                    <?php endif; ?>

                    <form id="contactForm" method="POST" action="">
                        <div class="form-group">
                            <input type="text" name="nombre" placeholder="Tu nombre" required value="<?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="form-group">
                            <select name="tipo_usuario" required>
                                <option value="" <?php echo $tipo_usuario === '' ? 'selected' : ''; ?>>¿Eres...?</option>
                                <option value="estudiante" <?php echo $tipo_usuario === 'estudiante' ? 'selected' : ''; ?>>Estudiante</option>
                                <option value="profesor" <?php echo $tipo_usuario === 'profesor' ? 'selected' : ''; ?>>Profesor</option>
                                <option value="padre" <?php echo $tipo_usuario === 'padre' ? 'selected' : ''; ?>>Padre de familia</option>
                                <option value="otro" <?php echo $tipo_usuario === 'otro' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <input type="email" name="email" placeholder="Tu correo electrónico" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="form-group">
                            <input type="text" name="asunto" placeholder="Asunto" required value="<?php echo htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <div class="form-group">
                            <textarea name="mensaje" placeholder="Tu mensaje" required><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>

                        <button type="submit" class="btn">
                            <i class="fas fa-paper-plane"></i> Enviar Mensaje
                        </button>
                    </form>

                    <div class="note-box">
                        <h3><i class="fas fa-info-circle"></i> Nota Importante</h3>
                        <p>Para pedidos de alimentos, recomendamos usar WhatsApp o hacer el pedido directamente desde nuestra página de inicio.</p>
                    </div>
                </div>
            </div>

            <div class="map-container">
                <div class="map-placeholder">
                    <i class="fas fa-map-marked-alt"></i>
                    <h3>Colegio San Francisco de Asís</h3>
                    <p>Calle 52 # 14-40, Barrio Villa Colombia, Cali, Colombia</p>
                </div>
                <!-- Si quieres mapa real: reemplaza lo anterior por:
                <iframe src="https://www.google.com/maps/embed?pb=... (obtén el embed de Google Maps con la dirección)" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                -->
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
        // Menú hamburguesa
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