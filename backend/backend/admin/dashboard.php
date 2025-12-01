<?php
require_once '../config.php';

// Verificar que sea administrador
if (!esAdmin()) {
    header('Location: ../login.php');
    exit;
}

$error = '';
$success = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!validarToken($token)) {
        $error = 'Error de seguridad. Intente nuevamente.';
    }
}

// Obtener estadísticas
$stats = [];
$turnos_hoy = [];
$turnos_semana = [];
$usuarios_mes = [];

try {
    $conn = conectarDB();

    // Estadísticas generales
    $stats['total_usuarios'] = $conn->query("SELECT COUNT(*) as total FROM usuarios")->fetch(PDO::FETCH_ASSOC)['total'];
    $stats['total_turnos'] = $conn->query("SELECT COUNT(*) as total FROM turnos")->fetch(PDO::FETCH_ASSOC)['total'];
    $stats['turnos_activos'] = $conn->query("SELECT COUNT(*) as total FROM turnos WHERE estado IN ('pendiente', 'confirmado')")->fetch(PDO::FETCH_ASSOC)['total'];
    $stats['total_oficinas'] = $conn->query("SELECT COUNT(*) as total FROM oficinas WHERE activa = 1")->fetch(PDO::FETCH_ASSOC)['total'];

    // Turnos de hoy
    $stmt = $conn->prepare("
        SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email, tt.nombre as tramite, o.nombre as oficina
        FROM turnos t
        INNER JOIN usuarios u ON t.id_usuario = u.id
        INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
        INNER JOIN oficinas o ON t.id_oficina = o.id
        WHERE DATE(t.fecha_hora) = CURDATE()
        ORDER BY t.fecha_hora ASC
    ");
    $stmt->execute();
    $turnos_hoy = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Turnos de la semana
    $stmt = $conn->prepare("
        SELECT DATE(t.fecha_hora) as fecha, COUNT(*) as total
        FROM turnos t
        WHERE t.fecha_hora BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(t.fecha_hora)
        ORDER BY fecha
    ");
    $stmt->execute();
    $turnos_semana = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Nuevos usuarios del mes
    $stmt = $conn->prepare("
        SELECT DATE(fecha_registro) as fecha, COUNT(*) as total
        FROM usuarios
        WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(fecha_registro)
        ORDER BY fecha
    ");
    $stmt->execute();
    $usuarios_mes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Trámites más populares
    $stmt = $conn->prepare("
        SELECT tt.nombre, COUNT(t.id) as total
        FROM tipo_tramites tt
        LEFT JOIN turnos t ON tt.id = t.id_tipo_tramite
        WHERE tt.activo = 1
        GROUP BY tt.id, tt.nombre
        ORDER BY total DESC
        LIMIT 5
    ");
    $stmt->execute();
    $tramites_populares = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Error en dashboard admin: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrativo - TrámitesFacil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .header {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            padding: 30px 0;
        }
        .sidebar {
            background: #f8f9fa;
            min-height: 100vh;
            border-right: 1px solid #e9ecef;
        }
        .sidebar .nav-link {
            color: #495057;
            padding: 12px 20px;
            border-radius: 0;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #667eea;
            color: white;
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
        .stats-card {
            text-align: center;
            padding: 20px;
        }
        .stats-card i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .turno-row {
            border-left: 4px solid #667eea;
            margin-bottom: 10px;
        }
        .turno-row.pendiente { border-left-color: #ffc107; }
        .turno-row.confirmado { border-left-color: #28a745; }
        .turno-row.atendido { border-left-color: #6c757d; }
        .turno-row.cancelado { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <h4 class="text-center mb-4">
                        <i class="fas fa-cogs"></i> Admin
                    </h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="usuarios.php">
                                <i class="fas fa-users"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="oficinas.php">
                                <i class="fas fa-building"></i> Oficinas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tramites.php">
                                <i class="fas fa-file-alt"></i> Trámites
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="turnos.php">
                                <i class="fas fa-calendar"></i> Turnos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reportes.php">
                                <i class="fas fa-chart-bar"></i> Reportes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="configuracion.php">
                                <i class="fas fa-cog"></i> Configuración
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Header -->
                <div class="header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h2><i class="fas fa-tachometer-alt"></i> Dashboard Administrativo</h2>
                            <p class="mb-0">Panel de control y estadísticas del sistema</p>
                        </div>
                        <div class="col-auto">
                            <div class="text-end">
                                <small>Usuario:</small><br>
                                <strong><?php echo $_SESSION['usuario']['nombre']; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Estadísticas principales -->
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <i class="fas fa-users text-primary"></i>
                            <h3><?php echo $stats['total_usuarios']; ?></h3>
                            <p class="text-muted">Usuarios Totales</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <i class="fas fa-calendar text-success"></i>
                            <h3><?php echo $stats['total_turnos']; ?></h3>
                            <p class="text-muted">Turnos Totales</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <i class="fas fa-clock text-warning"></i>
                            <h3><?php echo $stats['turnos_activos']; ?></h3>
                            <p class="text-muted">Turnos Activos</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card">
                            <i class="fas fa-building text-info"></i>
                            <h3><?php echo $stats['total_oficinas']; ?></h3>
                            <p class="text-muted">Oficinas Activas</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Turnos de hoy -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-day text-primary"></i> Turnos de Hoy
                                    <span class="badge bg-primary ms-2"><?php echo count($turnos_hoy); ?></span>
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($turnos_hoy)): ?>
                                    <p class="text-muted text-center">No hay turnos programados para hoy</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Hora</th>
                                                    <th>Turno</th>
                                                    <th>Usuario</th>
                                                    <th>Trámite</th>
                                                    <th>Oficina</th>
                                                    <th>Estado</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($turnos_hoy as $turno): ?>
                                                    <tr class="turno-row <?php echo $turno['estado']; ?>">
                                                        <td><?php echo date('H:i', strtotime($turno['fecha_hora'])); ?></td>
                                                        <td><strong>#<?php echo htmlspecialchars($turno['numero_turno']); ?></strong></td>
                                                        <td>
                                                            <?php echo htmlspecialchars($turno['usuario_nombre']); ?><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($turno['usuario_email']); ?></small>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($turno['tramite']); ?></td>
                                                        <td><?php echo htmlspecialchars($turno['oficina']); ?></td>
                                                        <td>
                                                            <span class="badge badge-<?php echo $turno['estado']; ?>">
                                                                <?php echo ucfirst($turno['estado']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary" onclick="verDetallesTurno(<?php echo $turno['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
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

                    <!-- Trámites más populares -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-chart-bar text-warning"></i> Trámites Más Populares
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($tramites_populares)): ?>
                                    <p class="text-muted text-center">Sin datos disponibles</p>
                                <?php else: ?>
                                    <?php foreach ($tramites_populares as $tramite): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span><?php echo htmlspecialchars($tramite['nombre']); ?></span>
                                            <span class="badge bg-primary"><?php echo $tramite['total']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficos -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-chart-line text-success"></i> Turnos de la Semana
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="turnosSemanaChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-user-plus text-info"></i> Nuevos Usuarios (30 días)
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="usuariosMesChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Detalles Turno -->
    <div class="modal fade" id="modalDetallesTurno" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Turno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modal-body">
                    <!-- Contenido dinámico -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de turnos de la semana
        const turnosSemanaCtx = document.getElementById('turnosSemanaChart').getContext('2d');
        new Chart(turnosSemanaCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($turnos_semana, 'fecha')); ?>,
                datasets: [{
                    label: 'Turnos',
                    data: <?php echo json_encode(array_column($turnos_semana, 'total')); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Gráfico de usuarios del mes
        const usuariosMesCtx = document.getElementById('usuariosMesChart').getContext('2d');
        new Chart(usuariosMesCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($usuarios_mes, 'fecha')); ?>,
                datasets: [{
                    label: 'Nuevos Usuarios',
                    data: <?php echo json_encode(array_column($usuarios_mes, 'total')); ?>,
                    backgroundColor: '#28a745'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        function verDetallesTurno(id_turno) {
            const modalBody = document.getElementById('modal-body');
            modalBody.innerHTML = `
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                    <p class="mt-3">Cargando detalles...</p>
                </div>
            `;

            const modal = new bootstrap.Modal(document.getElementById('modalDetallesTurno'));
            modal.show();

            // Aquí haríamos una llamada AJAX para obtener los detalles
            // Por ahora mostraremos información genérica
            setTimeout(() => {
                modalBody.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Información del Turno</h6>
                            <p><strong>Número:</strong> #${id_turno}</p>
                            <p><strong>Fecha:</strong> ${new Date().toLocaleDateString()}</p>
                            <p><strong>Estado:</strong> <span class="badge bg-primary">Pendiente</span></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Información del Usuario</h6>
                            <p><strong>Nombre:</strong> Usuario Ejemplo</p>
                            <p><strong>Email:</strong> usuario@ejemplo.com</p>
                            <p><strong>DNI:</strong> 12345678</p>
                        </div>
                    </div>
                `;
            }, 1000);
        }
    </script>
</body>
</html>