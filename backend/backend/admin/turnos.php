<?php
require_once '../config.php';

// Verificar que sea administrador
if (!esAdmin()) {
    header('Location: ../login.php');
    exit;
}

$error = '';
$success = '';
$turnos = [];
$filtros = [
    'fecha' => $_GET['fecha'] ?? date('Y-m-d'),
    'estado' => $_GET['estado'] ?? '',
    'oficina' => $_GET['oficina'] ?? ''
];

try {
    $conn = conectarDB();

    // Obtener oficinas para el filtro
    $oficinas = $conn->query("SELECT * FROM oficinas WHERE activa = 1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

    // Construir consulta con filtros
    $sql = "
        SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email, tt.nombre as tramite, o.nombre as oficina
        FROM turnos t
        INNER JOIN usuarios u ON t.id_usuario = u.id
        INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
        INNER JOIN oficinas o ON t.id_oficina = o.id
        WHERE 1=1
    ";
    $params = [];

    if ($filtros['fecha']) {
        $sql .= " AND DATE(t.fecha_hora) = ?";
        $params[] = $filtros['fecha'];
    }

    if ($filtros['estado']) {
        $sql .= " AND t.estado = ?";
        $params[] = $filtros['estado'];
    }

    if ($filtros['oficina']) {
        $sql .= " AND t.id_oficina = ?";
        $params[] = $filtros['oficina'];
    }

    $sql .= " ORDER BY t.fecha_hora ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Procesar acciones
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        $id_turno = (int)($_POST['id_turno'] ?? 0);
        $token = $_POST['csrf_token'] ?? '';

        if (!validarToken($token)) {
            $error = 'Error de seguridad. Intente nuevamente.';
        } elseif ($accion === 'atender' && $id_turno > 0) {
            $stmt = $conn->prepare("UPDATE turnos SET estado = 'atendido' WHERE id = ?");
            $stmt->execute([$id_turno]);
            $success = 'Turno marcado como atendido';
            registrarLog('TURNO_ATENDIDO', "Admin marcó turno #$id_turno como atendido");
            header('Location: turnos.php?' . http_build_query($filtros));
            exit;
        } elseif ($accion === 'confirmar' && $id_turno > 0) {
            $stmt = $conn->prepare("UPDATE turnos SET estado = 'confirmado' WHERE id = ?");
            $stmt->execute([$id_turno]);
            $success = 'Turno confirmado exitosamente';
            registrarLog('TURNO_CONFIRMADO', "Admin confirmó turno #$id_turno");
            header('Location: turnos.php?' . http_build_query($filtros));
            exit;
        } elseif ($accion === 'cancelar_admin' && $id_turno > 0) {
            $motivo = limpiarDatos($_POST['motivo'] ?? '');
            $stmt = $conn->prepare("UPDATE turnos SET estado = 'cancelado', notas = CONCAT(IFNULL(notas, ''), '\nCancelado por admin: ', ?) WHERE id = ?");
            $stmt->execute([$motivo, $id_turno]);
            $success = 'Turno cancelado exitosamente';
            registrarLog('TURNO_CANCELADO_ADMIN', "Admin canceló turno #$id_turno. Motivo: $motivo");
            header('Location: turnos.php?' . http_build_query($filtros));
            exit;
        }
    }

} catch(PDOException $e) {
    error_log("Error en gestión de turnos: " . $e->getMessage());
    $error = 'Error del sistema. Intente más tarde.';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Turnos - TrámitesFacil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
                            <a class="nav-link" href="dashboard.php">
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
                            <a class="nav-link active" href="turnos.php">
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-calendar-alt text-primary"></i> Gestión de Turnos
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </a>
                    </div>
                </div>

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

                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="fecha" class="form-label">Fecha</label>
                                <input type="date" class="form-control" id="fecha" name="fecha" value="<?php echo htmlspecialchars($filtros['fecha']); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="">Todos los estados</option>
                                    <option value="pendiente" <?php echo $filtros['estado'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="confirmado" <?php echo $filtros['estado'] === 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                                    <option value="atendido" <?php echo $filtros['estado'] === 'atendido' ? 'selected' : ''; ?>>Atendido</option>
                                    <option value="cancelado" <?php echo $filtros['estado'] === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="oficina" class="form-label">Oficina</label>
                                <select class="form-select" id="oficina" name="oficina">
                                    <option value="">Todas las oficinas</option>
                                    <?php foreach ($oficinas as $oficina): ?>
                                        <option value="<?php echo $oficina['id']; ?>" <?php echo $filtros['oficina'] == $oficina['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($oficina['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Lista de turnos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Turnos
                            <span class="badge bg-primary ms-2"><?php echo count($turnos); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($turnos)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No se encontraron turnos con los filtros seleccionados</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha/Hora</th>
                                            <th>Turno</th>
                                            <th>Usuario</th>
                                            <th>Contacto</th>
                                            <th>Trámite</th>
                                            <th>Oficina</th>
                                            <th>Estado</th>
                                            <th>Notas</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($turnos as $turno): ?>
                                            <tr class="turno-row <?php echo $turno['estado']; ?>">
                                                <td>
                                                    <small>
                                                        <?php echo date('d/m/Y', strtotime($turno['fecha_hora'])); ?><br>
                                                        <strong><?php echo date('H:i', strtotime($turno['fecha_hora'])); ?></strong>
                                                    </small>
                                                </td>
                                                <td><strong>#<?php echo htmlspecialchars($turno['numero_turno']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($turno['usuario_nombre']); ?></td>
                                                <td>
                                                    <small>
                                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($turno['usuario_email']); ?>
                                                    </small>
                                                </td>
                                                <td><?php echo htmlspecialchars($turno['tramite']); ?></td>
                                                <td><?php echo htmlspecialchars($turno['oficina']); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php echo $turno['estado']; ?>">
                                                        <?php echo ucfirst($turno['estado']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($turno['notas']): ?>
                                                        <i class="fas fa-sticky-note text-warning" title="<?php echo htmlspecialchars($turno['notas']); ?>"></i>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <?php if ($turno['estado'] === 'pendiente'): ?>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                                                                <input type="hidden" name="accion" value="confirmar">
                                                                <input type="hidden" name="id_turno" value="<?php echo $turno['id']; ?>">
                                                                <button type="submit" class="btn btn-success" title="Confirmar">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>

                                                        <?php if ($turno['estado'] === 'confirmado'): ?>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                                                                <input type="hidden" name="accion" value="atender">
                                                                <input type="hidden" name="id_turno" value="<?php echo $turno['id']; ?>">
                                                                <button type="submit" class="btn btn-primary" title="Atender">
                                                                    <i class="fas fa-user-check"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>

                                                        <?php if ($turno['estado'] !== 'atendido' && $turno['estado'] !== 'cancelado'): ?>
                                                            <button type="button" class="btn btn-danger" onclick="cancelarTurno(<?php echo $turno['id']; ?>)" title="Cancelar">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <button type="button" class="btn btn-info" onclick="verDetalles(<?php echo $turno['id']; ?>)" title="Ver detalles">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Cancelar Turno -->
    <div class="modal fade" id="modalCancelarTurno" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancelar Turno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="accion" value="cancelar_admin">
                    <input type="hidden" name="id_turno" id="id_turno_cancelar">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo de cancelación</label>
                            <textarea class="form-control" id="motivo" name="motivo" rows="3" required
                                      placeholder="Describe el motivo de la cancelación..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Confirmar Cancelación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detalles -->
    <div class="modal fade" id="modalDetalles" tabindex="-1">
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
        function cancelarTurno(id_turno) {
            document.getElementById('id_turno_cancelar').value = id_turno;
            new bootstrap.Modal(document.getElementById('modalCancelarTurno')).show();
        }

        function verDetalles(id_turno) {
            const modalBody = document.getElementById('modal-body');
            modalBody.innerHTML = `
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                    <p class="mt-3">Cargando detalles...</p>
                </div>
            `;

            const modal = new bootstrap.Modal(document.getElementById('modalDetalles'));
            modal.show();

            // Aquí haríamos una llamada AJAX para obtener los detalles
            setTimeout(() => {
                modalBody.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Función de detalles en desarrollo. Turno ID: ${id_turno}
                    </div>
                `;
            }, 500);
        }
    </script>
</body>
</html>