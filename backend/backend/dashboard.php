<?php
require_once 'config/config_clean.php';

// Verificar que el usuario esté logueado
if (!estaLogueado()) {
    header('Location: login.php?redirect=dashboard.php');
    exit;
}

$usuario_id = $_SESSION['usuario']['id'];
$error = '';
$success = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!validarToken($token)) {
        $error = 'Error de seguridad. Intente nuevamente.';
    } elseif ($accion === 'cancelar_turno') {
        $id_turno = (int)$_POST['id_turno'];
        try {
            $conn = conectarDB();
            $stmt = $conn->prepare("UPDATE turnos SET estado = 'cancelado' WHERE id = ? AND id_usuario = ?");
            $stmt->execute([$id_turno, $usuario_id]);

            if ($stmt->rowCount() > 0) {
                enviarNotificacion(
                    $usuario_id,
                    'Turno Cancelado',
                    "Tu turno #$id_turno ha sido cancelado correctamente.",
                    'cancelacion'
                );
                $success = 'Turno cancelado exitosamente';
                registrarLog('TURNO_CANCELADO', "Usuario canceló turno #$id_turno");
            }
        } catch(PDOException $e) {
            error_log("Error al cancelar turno: " . $e->getMessage());
            $error = 'Error al cancelar el turno';
        }
    }
}

// Obtener datos del dashboard
$turnos_activos = [];
$turnos_historial = [];
$notificaciones_no_leidas = 0;

try {
    $conn = conectarDB();

    // Obtener turnos activos
    $stmt = $conn->prepare("
        SELECT t.*, tt.nombre as tramite, o.nombre as oficina, o.direccion as direccion_oficina
        FROM turnos t
        INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
        INNER JOIN oficinas o ON t.id_oficina = o.id
        WHERE t.id_usuario = ? AND t.estado IN ('pendiente', 'confirmado')
        ORDER BY t.fecha_hora ASC
    ");
    $stmt->execute([$usuario_id]);
    $turnos_activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener historial de turnos
    $stmt = $conn->prepare("
        SELECT t.*, tt.nombre as tramite, o.nombre as oficina
        FROM turnos t
        INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
        INNER JOIN oficinas o ON t.id_oficina = o.id
        WHERE t.id_usuario = ? AND t.estado IN ('atendido', 'cancelado')
        ORDER BY t.fecha_hora DESC
        LIMIT 10
    ");
    $stmt->execute([$usuario_id]);
    $turnos_historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Contar notificaciones no leídas
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notificaciones WHERE id_usuario = ? AND leida = 0");
    $stmt->execute([$usuario_id]);
    $notificaciones_no_leidas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

} catch(PDOException $e) {
    error_log("Error en dashboard: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - TrámitesFacil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
        }
        .card {
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }
        .turno-card {
            border-left: 4px solid #667eea;
            transition: all 0.3s;
        }
        .turno-card:hover {
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        .badge-pendiente {
            background-color: #ffc107;
        }
        .badge-confirmado {
            background-color: #28a745;
        }
        .badge-cancelado {
            background-color: #dc3545;
        }
        .badge-atendido {
            background-color: #6c757d;
        }
        .stats-card {
            text-align: center;
            padding: 20px;
        }
        .stats-card i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .notification-item {
            border-left: 3px solid #667eea;
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .notification-item.unread {
            border-left-color: #ffc107;
            background: #fff3cd;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-building"></i> TrámitesFacil
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">Mi Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reservar_turno.php">Nuevo Turno</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['usuario']['nombre']; ?>
                            <?php if ($notificaciones_no_leidas > 0): ?>
                                <span class="badge bg-warning text-dark"><?php echo $notificaciones_no_leidas; ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-cog"></i> Configuración</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-bell"></i> Notificaciones</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <h2><i class="fas fa-tachometer-alt"></i> Mi Panel</h2>
                    <p class="mb-0">Gestiona tus trámites y turnos desde aquí</p>
                </div>
                <div class="col-auto">
                    <a href="reservar_turno.php" class="btn btn-light">
                        <i class="fas fa-plus"></i> Nuevo Turno
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <i class="fas fa-clock text-primary"></i>
                    <h4><?php echo count($turnos_activos); ?></h4>
                    <p class="text-muted">Turnos Activos</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <i class="fas fa-history text-success"></i>
                    <h4><?php echo count($turnos_historial); ?></h4>
                    <p class="text-muted">Historial</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <i class="fas fa-bell text-warning"></i>
                    <h4><?php echo $notificaciones_no_leidas; ?></h4>
                    <p class="text-muted">Notificaciones</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <i class="fas fa-file-alt text-info"></i>
                    <h4>5</h4>
                    <p class="text-muted">Trámites Disponibles</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Turnos Activos -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-check text-primary"></i> Mis Turnos Activos
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($turnos_activos)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No tienes turnos activos</p>
                                <a href="reservar_turno.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Reservar Turno
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($turnos_activos as $turno): ?>
                                <div class="card turno-card mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <h6 class="card-title mb-1">
                                                    <i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($turno['tramite']); ?>
                                                </h6>
                                                <p class="card-text mb-1">
                                                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($turno['oficina']); ?><br>
                                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($turno['direccion_oficina']); ?><br>
                                                    <i class="fas fa-calendar"></i> <?php echo formatearFecha($turno['fecha_hora']); ?><br>
                                                    <i class="fas fa-hashtag"></i> Turno: <strong><?php echo htmlspecialchars($turno['numero_turno']); ?></strong>
                                                </p>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <span class="badge badge-<?php echo $turno['estado']; ?> mb-2">
                                                    <?php echo ucfirst($turno['estado']); ?>
                                                </span>
                                                <br>
                                                <button class="btn btn-sm btn-outline-danger" onclick="cancelarTurno(<?php echo $turno['id']; ?>)">
                                                    <i class="fas fa-times"></i> Cancelar
                                                </button>
                                            </div>
                                        </div>
                                        <?php if ($turno['notas']): ?>
                                            <div class="mt-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-sticky-note"></i> <?php echo htmlspecialchars($turno['notas']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Historial de Turnos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history text-success"></i> Historial de Turnos
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($turnos_historial)): ?>
                            <p class="text-muted text-center">No tienes turnos en el historial</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Trámite</th>
                                            <th>Oficina</th>
                                            <th>Fecha</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($turnos_historial as $turno): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($turno['tramite']); ?></td>
                                                <td><?php echo htmlspecialchars($turno['oficina']); ?></td>
                                                <td><?php echo formatearFecha($turno['fecha_hora'], 'd/m/Y'); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php echo $turno['estado']; ?>">
                                                        <?php echo ucfirst($turno['estado']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Notificaciones -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bell text-warning"></i> Notificaciones
                            <?php if ($notificaciones_no_leidas > 0): ?>
                                <span class="badge bg-warning text-dark"><?php echo $notificaciones_no_leidas; ?></span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $notificaciones = [];
                        try {
                            $stmt = $conn->prepare("
                                SELECT * FROM notificaciones
                                WHERE id_usuario = ?
                                ORDER BY fecha_creacion DESC
                                LIMIT 5
                            ");
                            $stmt->execute([$usuario_id]);
                            $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch(PDOException $e) {
                            error_log("Error al obtener notificaciones: " . $e->getMessage());
                        }
                        ?>

                        <?php if (empty($notificaciones)): ?>
                            <p class="text-muted text-center">No tienes notificaciones</p>
                        <?php else: ?>
                            <?php foreach ($notificaciones as $notificacion): ?>
                                <div class="notification-item <?php echo $notificacion['leida'] ? '' : 'unread'; ?>">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($notificacion['titulo']); ?></h6>
                                    <p class="mb-1 small"><?php echo htmlspecialchars($notificacion['mensaje']); ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock"></i>
                                        <?php echo formatearFecha($notificacion['fecha_creacion'], 'd/m/Y H:i'); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para cancelar turno -->
    <form id="formCancelarTurno" method="POST" style="display: none;">
        <input type="hidden" name="accion" value="cancelar_turno">
        <input type="hidden" name="id_turno" id="id_turno_cancelar">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cancelarTurno(id_turno) {
            if (confirm('¿Estás seguro que deseas cancelar este turno?')) {
                document.getElementById('id_turno_cancelar').value = id_turno;
                document.getElementById('formCancelarTurno').submit();
            }
        }
    </script>
</body>
</html>