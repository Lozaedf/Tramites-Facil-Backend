<?php
require_once 'config/config_clean.php';

// Verificar que el usuario esté logueado
if (!estaLogueado()) {
    header('Location: /moyano/?ruta=login&redirect=reservar_turno');
    exit;
}

$id_tramite = isset($_GET['id_tramite']) ? (int)$_GET['id_tramite'] : 0;
$error = '';
$success = '';
$tramite = null;
$oficinas = [];

try {
    $conn = conectarDB();

    // Obtener información del trámite
    if ($id_tramite > 0) {
        $stmt = $conn->prepare("SELECT * FROM tipo_tramites WHERE id = ? AND activo = 1");
        $stmt->execute([$id_tramite]);
        $tramite = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener oficinas que realizan este trámite
    $stmt = $conn->prepare("
        SELECT o.* FROM oficinas o
        INNER JOIN tramites_oficina tof ON o.id = tof.id_oficina
        WHERE tof.id_tipo_tramite = ? AND o.activa = 1
        ORDER BY o.nombre
    ");
    $stmt->execute([$id_tramite]);
    $oficinas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Procesar reserva
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_oficina = (int)$_POST['id_oficina'];
        $fecha = limpiarDatos($_POST['fecha']);
        $horario = limpiarDatos($_POST['horario']);
        $notas = limpiarDatos($_POST['notas'] ?? '');
        $token = $_POST['csrf_token'] ?? '';

        if (!validarToken($token)) {
            $error = 'Error de seguridad. Intente nuevamente.';
        } elseif (empty($id_oficina) || empty($fecha) || empty($horario)) {
            $error = 'Por favor complete todos los campos obligatorios';
        } else {
            try {
                // Verificar disponibilidad del turno
                $fecha_hora = $fecha . ' ' . $horario . ':00';

                // Obtener capacidad de la oficina
                $stmt = $conn->prepare("SELECT capacidad_turno FROM oficinas WHERE id = ?");
                $stmt->execute([$id_oficina]);
                $oficina = $stmt->fetch(PDO::FETCH_ASSOC);
                $capacidad = $oficina['capacidad_turno'];

                // Contar turnos existentes para ese horario
                $stmt = $conn->prepare("
                    SELECT COUNT(*) as total FROM turnos
                    WHERE id_oficina = ? AND fecha_hora = ? AND estado IN ('pendiente', 'confirmado')
                ");
                $stmt->execute([$id_oficina, $fecha_hora]);
                $turnos_existentes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

                if ($turnos_existentes >= $capacidad) {
                    $error = 'No hay turnos disponibles para ese horario';
                } else {
                    // Generar número de turno
                    $stmt = $conn->prepare("
                        SELECT COUNT(*) as total FROM turnos
                        WHERE id_oficina = ? AND DATE(fecha_hora) = DATE(?)
                    ");
                    $stmt->execute([$id_oficina, $fecha_hora]);
                    $numero_turno = str_pad($stmt->fetch(PDO::FETCH_ASSOC)['total'] + 1, 3, '0', STR_PAD_LEFT);

                    // Crear el turno
                    $stmt = $conn->prepare("
                        INSERT INTO turnos (id_usuario, id_oficina, id_tipo_tramite, fecha_hora, numero_turno, estado, notas)
                        VALUES (?, ?, ?, ?, ?, 'pendiente', ?)
                    ");
                    $stmt->execute([
                        $_SESSION['usuario']['id'],
                        $id_oficina,
                        $id_tramite,
                        $fecha_hora,
                        $numero_turno,
                        $notas
                    ]);

                    // Enviar notificación al usuario
                    enviarNotificacion(
                        $_SESSION['usuario']['id'],
                        'Turno Reservado',
                        "Tu turno #$numero_turno para " . ($tramite ? $tramite['nombre'] : 'el trámite seleccionado') . " ha sido reservado para el " . formatearFecha($fecha_hora, 'd/m/Y H:i'),
                        'turno'
                    );

                    registrarLog('TURNO_RESERVADO', "Turno #$numero_turno reservado para usuario " . $_SESSION['usuario']['email']);

                    $success = 'Turno reservado exitosamente. Revisa tus notificaciones para los detalles.';
                    header('refresh:3;url=/?ruta=dashboard');
                }
            } catch(PDOException $e) {
                error_log("Error al reservar turno: " . $e->getMessage());
                $error = 'Error al reservar el turno. Intente nuevamente.';
            }
        }
    }
} catch(PDOException $e) {
    error_log("Error en reserva de turnos: " . $e->getMessage());
    $error = 'Error del sistema. Intente más tarde.';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Turno - TrámitesFacil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
        }
        .form-container {
            max-width: 800px;
            margin: 30px auto;
        }
        .tramite-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .horario-btn {
            margin: 5px;
        }
        .horario-btn:disabled {
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <h2><i class="fas fa-calendar-plus"></i> Reservar Turno</h2>
                    <p class="mb-0">Selecciona la oficina, fecha y horario para tu trámite</p>
                </div>
                <div class="col-auto">
                    <a href="index.php" class="btn btn-light">
                        <i class="fas fa-home"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <?php if ($tramite): ?>
                <div class="tramite-info">
                    <h4><i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($tramite['nombre']); ?></h4>
                    <p><?php echo htmlspecialchars($tramite['descripcion']); ?></p>
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Costo:</strong> $<?php echo number_format($tramite['costo'], 2); ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Tiempo:</strong> <?php echo htmlspecialchars($tramite['tiempo_estimado']); ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Requisitos:</strong> Ver documentación
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (empty($tramite)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    Trámite no encontrado. Por favor selecciona un trámite desde la página principal.
                </div>
                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Volver a Trámites
                    </a>
                </div>
            <?php elseif (empty($oficinas)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    No hay oficinas disponibles para este trámite en este momento.
                </div>
                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Volver a Trámites
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" id="formReserva">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

                    <div class="mb-4">
                        <label for="id_oficina" class="form-label">
                            <i class="fas fa-building"></i> Oficina
                        </label>
                        <select class="form-select" id="id_oficina" name="id_oficina" required onchange="actualizarCalendario()">
                            <option value="">Selecciona una oficina</option>
                            <?php foreach ($oficinas as $oficina): ?>
                                <option value="<?php echo $oficina['id']; ?>"
                                        data-capacidad="<?php echo $oficina['capacidad_turno']; ?>"
                                        data-tiempo="<?php echo $oficina['tiempo_atencion_minutos']; ?>">
                                    <?php echo htmlspecialchars($oficina['nombre']); ?> -
                                    <?php echo htmlspecialchars($oficina['direccion']); ?>
                                    (Capacidad: <?php echo $oficina['capacidad_turno']; ?> turnos)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="fecha" class="form-label">
                            <i class="fas fa-calendar"></i> Fecha
                        </label>
                        <input type="date" class="form-control" id="fecha" name="fecha" required onchange="actualizarHorarios()"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-clock"></i> Horario Disponible
                        </label>
                        <div id="horarios" class="d-flex flex-wrap">
                            <p class="text-muted">Por favor selecciona una oficina y fecha primero</p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="notas" class="form-label">
                            <i class="fas fa-sticky-note"></i> Notas Adicionales (opcional)
                        </label>
                        <textarea class="form-control" id="notas" name="notas" rows="3"
                                  placeholder="Comentarios adicionales sobre tu trámite..."></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check"></i> Reservar Turno
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let horariosDisponibles = [];

        function actualizarCalendario() {
            const oficinaSelect = document.getElementById('id_oficina');
            const fechaInput = document.getElementById('fecha');
            const horariosDiv = document.getElementById('horarios');

            if (oficinaSelect.value && fechaInput.value) {
                actualizarHorarios();
            } else {
                horariosDiv.innerHTML = '<p class="text-muted">Por favor selecciona una oficina y fecha primero</p>';
            }
        }

        function actualizarHorarios() {
            const id_oficina = document.getElementById('id_oficina').value;
            const fecha = document.getElementById('fecha').value;
            const horariosDiv = document.getElementById('horarios');

            if (!id_oficina || !fecha) {
                horariosDiv.innerHTML = '<p class="text-muted">Por favor selecciona una oficina y fecha primero</p>';
                return;
            }

            // Generar horarios de 8:00 a 14:00 con intervalos de 15 minutos
            const horarios = [];
            for (let hora = 8; hora < 14; hora++) {
                for (let minuto = 0; minuto < 60; minuto += 15) {
                    horarios.push(`${hora.toString().padStart(2, '0')}:${minuto.toString().padStart(2, '0')}`);
                }
            }

            horariosDiv.innerHTML = '';
            const today = new Date();
            const selectedDate = new Date(fecha);

            // Validar que la fecha no sea en el pasado
            if (selectedDate < today.setHours(0,0,0,0)) {
                horariosDiv.innerHTML = '<p class="text-danger">No se pueden seleccionar fechas pasadas</p>';
                return;
            }

            // Validar que no sea fin de semana
            const dayOfWeek = selectedDate.getDay();
            if (dayOfWeek === 0 || dayOfWeek === 6) {
                horariosDiv.innerHTML = '<p class="text-warning">La oficina no atiende fines de semana</p>';
                return;
            }

            horarios.forEach(horario => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-outline-primary horario-btn';
                btn.textContent = horario;
                btn.onclick = function() {
                    seleccionarHorario(this, horario);
                };
                horariosDiv.appendChild(btn);
            });
        }

        function seleccionarHorario(btn, horario) {
            // Desmarcar todos los botones
            document.querySelectorAll('.horario-btn').forEach(b => {
                b.classList.remove('btn-primary');
                b.classList.add('btn-outline-primary');
            });

            // Marcar el botón seleccionado
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-primary');

            // Crear input hidden para el horario
            let inputHorario = document.getElementById('horario_hidden');
            if (!inputHorario) {
                inputHorario = document.createElement('input');
                inputHorario.type = 'hidden';
                inputHorario.id = 'horario_hidden';
                inputHorario.name = 'horario';
                document.getElementById('formReserva').appendChild(inputHorario);
            }
            inputHorario.value = horario;
        }

        // Validar que se haya seleccionado un horario antes de enviar
        document.getElementById('formReserva').addEventListener('submit', function(e) {
            const horarioSeleccionado = document.getElementById('horario_hidden');
            if (!horarioSeleccionado || !horarioSeleccionado.value) {
                e.preventDefault();
                alert('Por favor selecciona un horario');
            }
        });

        document.getElementById('fecha').addEventListener('change', actualizarHorarios);
    </script>
</body>
</html>