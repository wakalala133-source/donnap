<?php
session_start();
require_once 'conexion.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = intval($_SESSION['user_id']);
$stmt = $conn->prepare('SELECT nombre, grado FROM usuarios WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($userName, $userGrado);
$stmt->fetch();
$stmt->close();

if (($userGrado ?? '') !== 'Padre de familia') {
    header('Location: menu.php');
    exit();
}

$mensaje = '';
$errores = [];

function buildCommaList($items) {
    return is_array($items) ? implode(',', array_filter($items)) : trim((string)$items);
}

$parentRequest = null;
$stmt = $conn->prepare('SELECT * FROM parent_requests WHERE user_id = ? ORDER BY creado_en DESC LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $parentRequest = $result->fetch_assoc();
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_request') {
        $nombre_estudiante = trim($_POST['nombre_estudiante'] ?? '');
        $grado_estudiante = trim($_POST['grado_estudiante'] ?? '');
        $nombre_acudiente = trim($_POST['nombre_acudiente'] ?? '');
        $telefono_contacto = trim($_POST['telefono_contacto'] ?? '');
        $fecha_formulario = trim($_POST['fecha_formulario'] ?? date('Y-m-d'));
        $modalidad_pago = trim($_POST['modalidad_pago'] ?? '');
        $fecha_exacta = trim($_POST['fecha_exacta'] ?? '');
        $fecha_desde = trim($_POST['fecha_desde'] ?? '');
        $fecha_hasta = trim($_POST['fecha_hasta'] ?? '');
        $mes_pago = trim($_POST['mes_pago'] ?? '');
        $tipo_servicio = buildCommaList($_POST['tipo_servicio'] ?? []);
        $dias_semana = buildCommaList($_POST['dias_semana'] ?? []);
        $observaciones = trim($_POST['observaciones'] ?? '');
        $valor_por_dia = trim($_POST['valor_por_dia'] ?? '');
        $numero_dias = trim($_POST['numero_dias'] ?? '');
        $total_pago = trim($_POST['total_pago'] ?? '');
        $metodo_pago = trim($_POST['metodo_pago'] ?? '');
        $referencia_pago = trim($_POST['referencia_pago'] ?? '');
        $firma_padre = trim($_POST['firma_padre'] ?? '');
        $firma_cafeteria = trim($_POST['firma_cafeteria'] ?? '');
        $comprobanteFile = $_FILES['comprobante'] ?? null;

        if ($nombre_estudiante === '') {
            $errores[] = 'Nombre del estudiante es obligatorio.';
        }
        if ($grado_estudiante === '') {
            $errores[] = 'Grado o curso del estudiante es obligatorio.';
        }
        if ($nombre_acudiente === '') {
            $errores[] = 'Nombre del padre/madre/acudiente es obligatorio.';
        }
        if ($telefono_contacto === '') {
            $errores[] = 'Teléfono de contacto es obligatorio.';
        }
        if ($modalidad_pago === '') {
            $errores[] = 'Selecciona una modalidad de pago.';
        }
        if ($modalidad_pago === 'Diario' && $fecha_exacta === '') {
            $errores[] = 'Selecciona la fecha exacta del consumo.';
        }
        if ($modalidad_pago === 'Semanal' && ($fecha_desde === '' || $fecha_hasta === '')) {
            $errores[] = 'Selecciona el rango de fechas para el pago semanal.';
        }
        if ($modalidad_pago === 'Mensual' && $mes_pago === '') {
            $errores[] = 'Selecciona el mes de pago mensual.';
        }
        if ($tipo_servicio === '') {
            $errores[] = 'Selecciona al menos un tipo de servicio.';
        }
        if ($dias_semana === '') {
            $errores[] = 'Selecciona los días de la semana.';
        }
        if ($valor_por_dia === '' || !is_numeric($valor_por_dia) || floatval($valor_por_dia) <= 0) {
            $errores[] = 'Ingrese una cantidad válida para día/semana/mes.';
        }

        $comprobanteUrl = $parentRequest['comprobante_url'] ?? null;
        if ($comprobanteFile && !empty($comprobanteFile['name'])) {
            $validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if ($comprobanteFile['error'] !== UPLOAD_ERR_OK) {
                $errores[] = 'Error al subir la imagen.';
            } elseif (!in_array($comprobanteFile['type'], $validTypes, true)) {
                $errores[] = 'La imagen debe ser JPEG, PNG o WEBP.';
            } elseif ($comprobanteFile['size'] > 5 * 1024 * 1024) {
                $errores[] = 'La imagen no puede superar 5 MB.';
            }
        } elseif (empty($parentRequest)) {
            $errores[] = 'Sube una imagen.';
        }

        if (empty($errores) && $comprobanteFile && !empty($comprobanteFile['name'])) {
            $uploadDir = __DIR__ . '/uploads/comprobantes_padres/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileExt = pathinfo($comprobanteFile['name'], PATHINFO_EXTENSION);
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($comprobanteFile['name'], PATHINFO_FILENAME));
            $fileName = time() . '_' . $safeName . '.' . $fileExt;
            $destPath = $uploadDir . $fileName;
            if (move_uploaded_file($comprobanteFile['tmp_name'], $destPath)) {
                $comprobanteUrl = 'uploads/comprobantes_padres/' . $fileName;
            } else {
                $errores[] = 'No se pudo guardar el comprobante.';
            }
        }

        if (empty($errores)) {
            if ($parentRequest) {
                $stmt = $conn->prepare(
                    "UPDATE parent_requests SET nombre_estudiante = ?, grado_estudiante = ?, nombre_acudiente = ?, telefono_contacto = ?, fecha_formulario = ?, modalidad_pago = ?, fecha_exacta = ?, fecha_desde = ?, fecha_hasta = ?, mes_pago = ?, tipo_servicio = ?, dias_semana = ?, observaciones = ?, valor_por_dia = ?, numero_dias = ?, total_pago = ?, metodo_pago = ?, referencia_pago = ?, firma_padre = ?, firma_cafeteria = ?, comprobante_url = ?, estado = 'pendiente' WHERE id = ?"
                );
                $stmt->bind_param('sssssssssssssdidsssssi', $nombre_estudiante, $grado_estudiante, $nombre_acudiente, $telefono_contacto, $fecha_formulario, $modalidad_pago, $fecha_exacta, $fecha_desde, $fecha_hasta, $mes_pago, $tipo_servicio, $dias_semana, $observaciones, $valor_por_dia, $numero_dias, $total_pago, $metodo_pago, $referencia_pago, $firma_padre, $firma_cafeteria, $comprobanteUrl, $parentRequest['id']);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO parent_requests (user_id, nombre_estudiante, grado_estudiante, nombre_acudiente, telefono_contacto, fecha_formulario, modalidad_pago, fecha_exacta, fecha_desde, fecha_hasta, mes_pago, tipo_servicio, dias_semana, observaciones, valor_por_dia, numero_dias, total_pago, metodo_pago, referencia_pago, firma_padre, firma_cafeteria, comprobante_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('isssssssssssssddisssss', $userId, $nombre_estudiante, $grado_estudiante, $nombre_acudiente, $telefono_contacto, $fecha_formulario, $modalidad_pago, $fecha_exacta, $fecha_desde, $fecha_hasta, $mes_pago, $tipo_servicio, $dias_semana, $observaciones, $valor_por_dia, $numero_dias, $total_pago, $metodo_pago, $referencia_pago, $firma_padre, $firma_cafeteria, $comprobanteUrl);
            }

            if ($stmt->execute()) {
                $mensaje = 'Solicitud guardada correctamente. El admin podrá revisar tu formulario y darte seguimiento.';
                if (!$parentRequest) {
                    $parentRequest = $conn->query('SELECT * FROM parent_requests WHERE user_id = ' . $userId . ' ORDER BY creado_en DESC LIMIT 1')->fetch_assoc();
                } else {
                    $parentRequest = array_merge($parentRequest, [
                        'nombre_estudiante' => $nombre_estudiante,
                        'grado_estudiante' => $grado_estudiante,
                        'nombre_acudiente' => $nombre_acudiente,
                        'telefono_contacto' => $telefono_contacto,
                        'fecha_formulario' => $fecha_formulario,
                        'modalidad_pago' => $modalidad_pago,
                        'fecha_exacta' => $fecha_exacta,
                        'fecha_desde' => $fecha_desde,
                        'fecha_hasta' => $fecha_hasta,
                        'mes_pago' => $mes_pago,
                        'tipo_servicio' => $tipo_servicio,
                        'dias_semana' => $dias_semana,
                        'observaciones' => $observaciones,
                        'valor_por_dia' => $valor_por_dia,
                        'numero_dias' => $numero_dias,
                        'total_pago' => $total_pago,
                        'metodo_pago' => $metodo_pago,
                        'referencia_pago' => $referencia_pago,
                        'firma_padre' => $firma_padre,
                        'firma_cafeteria' => $firma_cafeteria,
                        'comprobante_url' => $comprobanteUrl,
                        'estado' => 'pendiente',
                    ]);
                }
            } else {
                $errores[] = 'Error al guardar la solicitud: ' . $conn->error;
            }
            $stmt->close();
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'send_message' && !empty($parentRequest)) {
        $mensajePadre = trim($_POST['mensaje_padre'] ?? '');
        if ($mensajePadre === '') {
            $errores[] = 'Escribe un mensaje antes de enviarlo.';
        }
        if (empty($errores)) {
            $stmt = $conn->prepare('INSERT INTO parent_messages (request_id, user_id, remitente, mensaje) VALUES (?, ?, ?, ?)');
            $remitente = 'padre';
            $stmt->bind_param('iiss', $parentRequest['id'], $userId, $remitente, $mensajePadre);
            if ($stmt->execute()) {
                $mensaje = 'Mensaje enviado al admin.';
            } else {
                $errores[] = 'Error al enviar el mensaje: ' . $conn->error;
            }
            $stmt->close();
        }
    }
}

$messages = [];
if (!empty($parentRequest['id'])) {
    $stmt = $conn->prepare('SELECT pm.*, u.nombre AS usuario_nombre FROM parent_messages pm LEFT JOIN usuarios u ON pm.user_id = u.id WHERE pm.request_id = ? ORDER BY pm.creado_en ASC');
    $stmt->bind_param('i', $parentRequest['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
}

// Servir mensajes via AJAX
if (isset($_GET['action']) && $_GET['action'] === 'get_messages' && isset($_GET['request_id'])) {
    $requestId = intval($_GET['request_id']);
    
    $stmt = $conn->prepare('SELECT pm.*, u.nombre AS usuario_nombre FROM parent_messages pm LEFT JOIN usuarios u ON pm.user_id = u.id WHERE pm.request_id = ? ORDER BY pm.creado_en ASC');
    $stmt->bind_param('i', $requestId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        while ($msg = $result->fetch_assoc()) {
            echo '<div class="message-box ' . ($msg['remitente'] === 'admin' ? 'message-admin' : 'message-user') . '">';
            echo '<strong>' . ($msg['remitente'] === 'admin' ? 'Admin' : 'Tú') . ' - ' . htmlspecialchars(date('d/m/Y H:i', strtotime($msg['creado_en']))) . '</strong>';
            echo '<div>' . nl2br(htmlspecialchars($msg['mensaje'])) . '</div>';
            echo '</div>';
        }
    } else {
        echo '<p class="muted-text">Aún no tienes mensajes registrados. Escribe uno a continuación.</p>';
    }
    
    $stmt->close();
    exit();
}

$tipoServicioOpciones = ['Almuerzo', 'Refrigerio de la mañana', 'Plan Completo'];
$diasSemanaOpciones = ['L', 'M', 'M', 'J', 'V'];
$metodosPago = ['Efectivo', 'Transferencia', 'Tarjeta'];

function checkedValue($name, $value) {
    $data = $_POST[$name] ?? null;
    if (is_array($data)) {
        return in_array($value, $data, true) ? 'checked' : '';
    }
    if (!empty($GLOBALS['parentRequest'][$name])) {
        return in_array($value, explode(',', $GLOBALS['parentRequest'][$name]), true) ? 'checked' : '';
    }
    return '';
}

function fieldValue($field) {
    return htmlspecialchars($_POST[$field] ?? $GLOBALS['parentRequest'][$field] ?? '');
}

function selectedValue($field, $value) {
    return (($_POST[$field] ?? $GLOBALS['parentRequest'][$field] ?? '') === $value) ? 'selected' : '';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario Padre - Doña Pica's</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="menu.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        body.parent-form-page {
            background-color: #5d4037;
            background-image: linear-gradient(rgba(93, 64, 55, 0.75), rgba(93, 64, 55, 0.75)), url('https://i.pinimg.com/originals/f2/28/ab/f228aba1e0d7742c2c167d93358269a6.gif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #ffffff;
        }

        body.parent-form-page .container,
        body.parent-form-page .card,
        body.parent-form-page .parent-info-panel,
        body.parent-form-page .alert,
        body.parent-form-page .request-summary-card {
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.18);
        }
    </style>
</head>
<body class="parent-form-page">
    <?php include 'header_nav.php'; ?>

    <div class="container">
        <div class="parent-info-panel">
            <div class="info-text">
                <h2>Saldo para tu hijo</h2>
                <p>Como padre puedes fijar un límite diario, semanal o mensual para que tu hijo pida desde el menú dentro de ese presupuesto.</p>
            </div>
            <a href="menu.php" class="btn-primary"><i class="fas fa-utensils"></i> Ver menú y comprar ahora</a>
        </div>
    </div>

    <div class="container">
        <?php if ($mensaje): ?><div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div><?php endif; ?>
        <?php if (!empty($errores)): ?><div class="alert alert-error"><?php echo implode('<br>', array_map('htmlspecialchars', $errores)); ?></div><?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_request">
                    <div class="section-card">
                        <div class="section-header"><h3>Datos del estudiante</h3><span class="section-tag">Información</span></div>
                        <div class="form-grid">
                            <div class="form-group"><label>Nombre del estudiante</label><input type="text" name="nombre_estudiante" value="<?php echo fieldValue('nombre_estudiante'); ?>" required></div>
                            <div class="form-group"><label>Grado o curso</label><input type="text" name="grado_estudiante" value="<?php echo fieldValue('grado_estudiante'); ?>" required></div>
                            <div class="form-group"><label>Nombre del padre, madre o acudiente</label><input type="text" name="nombre_acudiente" value="<?php echo fieldValue('nombre_acudiente'); ?>" required></div>
                            <div class="form-group"><label>Teléfono de contacto</label><input type="tel" name="telefono_contacto" value="<?php echo fieldValue('telefono_contacto'); ?>" required></div>
                            <div class="form-group"><label>Fecha del formulario</label><input type="date" name="fecha_formulario" value="<?php echo fieldValue('fecha_formulario') ?: date('Y-m-d'); ?>" required></div>
                        </div>
                    </div>

                    <div class="section-card">
                        <div class="section-header"><h3>Modalidad de Pago</h3><span class="section-tag">Límite</span></div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Modalidad</label>
                                <select name="modalidad_pago" id="modalidad_pago" required>
                                    <option value="">Selecciona</option>
                                    <option value="Diario" <?php echo selectedValue('modalidad_pago', 'Diario'); ?>>Por Día</option>
                                    <option value="Semanal" <?php echo selectedValue('modalidad_pago', 'Semanal'); ?>>Por Semana</option>
                                    <option value="Mensual" <?php echo selectedValue('modalidad_pago', 'Mensual'); ?>>Mensual</option>
                                </select>
                            </div>
                            <div class="form-group" id="group-fecha-exacta"><label>Fecha exacta del consumo</label><input type="date" name="fecha_exacta" value="<?php echo fieldValue('fecha_exacta'); ?>"></div>
                            <div class="form-group" id="group-fecha-rango"><label>Rango de fechas</label><div class="form-row"><input type="date" name="fecha_desde" value="<?php echo fieldValue('fecha_desde'); ?>"><input type="date" name="fecha_hasta" value="<?php echo fieldValue('fecha_hasta'); ?>"></div></div>
                            <div class="form-group" id="group-mes-pago"><label>Mes de pago</label><input type="text" name="mes_pago" placeholder="Ej. mayo" value="<?php echo fieldValue('mes_pago'); ?>"></div>
                        </div>
                    </div>

                    <div class="section-card">
                        <div class="section-header"><h3>Detalle de los Alimentos</h3><span class="section-tag">Pedidos</span></div>
                        <div class="form-group"><label>Tipo de servicio</label><div class="checkbox-panel">
                            <?php foreach ($tipoServicioOpciones as $servicio): ?>
                                <label><input type="checkbox" name="tipo_servicio[]" value="<?php echo htmlspecialchars($servicio); ?>" <?php echo checkedValue('tipo_servicio', $servicio); ?>> <?php echo htmlspecialchars($servicio); ?></label>
                            <?php endforeach; ?>
                        </div></div>
                        <div class="form-group"><label>Días de la semana</label><div class="checkbox-panel">
                            <?php foreach ($diasSemanaOpciones as $dia): ?>
                                <label class="day-pill"><input type="checkbox" name="dias_semana[]" value="<?php echo htmlspecialchars($dia); ?>" <?php echo checkedValue('dias_semana', $dia); ?>> <?php echo htmlspecialchars($dia); ?></label>
                            <?php endforeach; ?>
                        </div></div>
                        <div class="form-group"><label>Observaciones / alergias</label><textarea name="observaciones"><?php echo fieldValue('observaciones'); ?></textarea></div>
                    </div>

                    <div class="section-card">
                        <div class="section-header"><h3>Saldo y comprobante</h3><span class="section-tag">Presupuesto</span></div>
                        <div class="section-note">
                            <strong>Nota:</strong> Este monto limita el gasto del hijo al pedir en el menú. Usa la modalidad para ajustar el presupuesto diario, semanal o mensual.
                        </div>
                        <div class="form-grid">
                            <div class="form-group"><label>Saldo disponible para el hijo</label><input type="number" step="0.01" name="valor_por_dia" value="<?php echo fieldValue('valor_por_dia'); ?>" required></div>
                            <div class="form-group"><label>Subir imagen</label><input type="file" name="comprobante" accept="image/*"></div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Guardar solicitud</button>
                </form>
            </div>
        </div>

        <?php if ($parentRequest): ?>
            <div class="card card-spaced request-summary-card">
                <div class="card-body request-summary-body">
                    <h2>Seguimiento de la solicitud</h2>
                    <div class="request-summary-grid">
                        <div class="summary-item">
                            <span>Estado</span>
                            <strong class="status-pill <?php echo $parentRequest['estado'] === 'aprobado' ? 'status-aprobado' : ($parentRequest['estado'] === 'rechazado' ? 'status-rechazado' : 'status-pendiente'); ?>"><?php echo htmlspecialchars(ucfirst($parentRequest['estado'])); ?></strong>
                        </div>
                        <div class="summary-item">
                            <span>Fecha enviada</span>
                            <strong><?php echo htmlspecialchars(date('d/m/Y', strtotime($parentRequest['fecha_formulario']))); ?></strong>
                        </div>
                        <div class="summary-item">
                            <span>Límite</span>
                            <strong>$<?php echo number_format($parentRequest['valor_por_dia'], 2, ',', '.'); ?> / <?php echo htmlspecialchars($parentRequest['modalidad_pago']); ?></strong>
                        </div>
                        <div class="summary-item">
                            <span>Modalidad</span>
                            <strong><?php echo htmlspecialchars($parentRequest['modalidad_pago']); ?></strong>
                        </div>
                        <?php if (!empty($parentRequest['comprobante_url'])): ?>
                            <div class="summary-item summary-item-full">
                                <span>Imagen</span>
                                <strong><a href="<?php echo htmlspecialchars($parentRequest['comprobante_url']); ?>" target="_blank">Ver imagen</a></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a href="menu.php" class="btn-secondary"><i class="fas fa-shopping-cart"></i> Comprar menú para mi hijo</a>
                </div>
            </div>

        <?php endif; ?>
    </div>

    <script>
        const modalidadSelect = document.getElementById('modalidad_pago');
        const groupExacta = document.getElementById('group-fecha-exacta');
        const groupRango = document.getElementById('group-fecha-rango');
        const groupMes = document.getElementById('group-mes-pago');

        function updateModalidad() {
            const value = modalidadSelect.value;
            groupExacta.style.display = value === 'Diario' ? 'block' : 'none';
            groupRango.style.display = value === 'Semanal' ? 'block' : 'none';
            groupMes.style.display = value === 'Mensual' ? 'block' : 'none';
        }
        modalidadSelect.addEventListener('change', updateModalidad);
        updateModalidad();


    </script>
</body>
</html>
