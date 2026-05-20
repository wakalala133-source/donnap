<?php
// conexion.php
$host = "localhost";
$user = "root";
$pass = "";               // en XAMPP casi siempre es vacío
$bd   = "donna_picas";     // ← tu base de datos

$conn = new mysqli($host, $user, $pass, $bd);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Asegurar que exista el campo qr_code para iniciar sesión con QR
$columnExists = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'qr_code'");
if ($columnExists && $columnExists->num_rows === 0) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN qr_code VARCHAR(255) UNIQUE NULL");
}

// Asegurar que exista el campo ocupacion para padres de familia
$columnExists = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'ocupacion'");
if ($columnExists && $columnExists->num_rows === 0) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN ocupacion VARCHAR(100) NULL");
}

// Asegurar tabla de preferencias parentales
$tableExists = $conn->query("SHOW TABLES LIKE 'parent_preferences'");
if ($tableExists && $tableExists->num_rows === 0) {
    $conn->query(
        "CREATE TABLE parent_preferences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            nombre_hijo VARCHAR(150) NULL,
            limite_monto DECIMAL(10,2) NULL,
            limite_periodo VARCHAR(20) NULL,
            alergias TEXT NULL,
            preferencias TEXT NULL,
            restricciones TEXT NULL,
            comprobante_url VARCHAR(255) NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
} else {
    $columnsToEnsure = [
        'nombre_hijo' => "ALTER TABLE parent_preferences ADD COLUMN nombre_hijo VARCHAR(150) NULL",
        'limite_monto' => "ALTER TABLE parent_preferences ADD COLUMN limite_monto DECIMAL(10,2) NULL",
        'limite_periodo' => "ALTER TABLE parent_preferences ADD COLUMN limite_periodo VARCHAR(20) NULL",
        'comprobante_url' => "ALTER TABLE parent_preferences ADD COLUMN comprobante_url VARCHAR(255) NULL",
    ];

    foreach ($columnsToEnsure as $column => $alterSql) {
        $columnExists = $conn->query("SHOW COLUMNS FROM parent_preferences LIKE '{$column}'");
        if ($columnExists && $columnExists->num_rows === 0) {
            $conn->query($alterSql);
        }
    }
}

// Asegurar tabla de solicitudes de padres
$tableExists = $conn->query("SHOW TABLES LIKE 'parent_requests'");
if ($tableExists && $tableExists->num_rows === 0) {
    $conn->query(
        "CREATE TABLE parent_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            nombre_estudiante VARCHAR(200) NOT NULL,
            grado_estudiante VARCHAR(100) NOT NULL,
            nombre_acudiente VARCHAR(200) NOT NULL,
            telefono_contacto VARCHAR(50) NOT NULL,
            fecha_formulario DATE NOT NULL,
            modalidad_pago VARCHAR(50) NOT NULL,
            fecha_exacta DATE NULL,
            fecha_desde DATE NULL,
            fecha_hasta DATE NULL,
            mes_pago VARCHAR(50) NULL,
            tipo_servicio VARCHAR(255) NULL,
            dias_semana VARCHAR(255) NULL,
            observaciones TEXT NULL,
            valor_por_dia DECIMAL(10,2) NULL,
            numero_dias INT NULL,
            total_pago DECIMAL(10,2) NULL,
            metodo_pago VARCHAR(50) NULL,
            referencia_pago VARCHAR(150) NULL,
            firma_padre VARCHAR(200) NULL,
            firma_cafeteria VARCHAR(200) NULL,
            comprobante_url VARCHAR(255) NULL,
            estado VARCHAR(50) DEFAULT 'pendiente',
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

// Asegurar tabla de mensajes parentales
$tableExists = $conn->query("SHOW TABLES LIKE 'parent_messages'");
if ($tableExists && $tableExists->num_rows === 0) {
    $conn->query(
        "CREATE TABLE parent_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            request_id INT NOT NULL,
            user_id INT NOT NULL,
            remitente VARCHAR(50) NOT NULL,
            mensaje TEXT NOT NULL,
            leido TINYINT(1) DEFAULT 0,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (request_id) REFERENCES parent_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

// Función para verificar si el usuario es admin
function esAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

// Función para redirigir si no es admin (nombre en español)
function requiereAdmin() {
    if (!esAdmin()) {
        header('Location: login.php');
        exit;
    }
}

// Alias en inglés para compatibilidad con código que usa requireAdmin()
function requireAdmin() {
    requiereAdmin();
}
?>