<?php
require_once 'config/config_clean.php';

// Script para enviar notificaciones automáticas
// Este script debería ejecutarse periódicamente (cron job)

function enviarRecordatoriosTurnos() {
    try {
        $conn = conectarDB();

        // Obtener turnos para mañana que estén confirmados
        $stmt = $conn->prepare("
            SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email,
                   tt.nombre as tramite, o.nombre as oficina
            FROM turnos t
            INNER JOIN usuarios u ON t.id_usuario = u.id
            INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
            INNER JOIN oficinas o ON t.id_oficina = o.id
            WHERE t.estado = 'confirmado'
            AND DATE(t.fecha_hora) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND t.id NOT IN (
                SELECT DISTINCT id_turno FROM notificaciones
                WHERE tipo = 'recordatorio'
                AND fecha_creacion >= CURDATE()
            )
        ");
        $stmt->execute();
        $turnos_manana = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($turnos_manana as $turno) {
            $mensaje = "Recordatorio: Tienes un turno mañana a las " .
                      date('H:i', strtotime($turno['fecha_hora'])) .
                      " para el trámite de " . $turno['tramite'] .
                      " en la oficina " . $turno['oficina'] .
                      ". Tu número de turno es #" . $turno['numero_turno'] . ".";

            // Guardar notificación en la base de datos
            enviarNotificacion(
                $turno['id_usuario'],
                'Recordatorio de Turno',
                $mensaje,
                'recordatorio'
            );

            // Aquí también podrías enviar un email real
            // enviarEmailRecordatorio($turno['usuario_email'], $mensaje);

            registrarLog('RECORDATORIO_ENVIADO', "Recordatorio enviado para turno #{$turno['id']} - {$turno['usuario_email']}");
        }

        return count($turnos_manana);
    } catch(PDOException $e) {
        error_log("Error al enviar recordatorios: " . $e->getMessage());
        return 0;
    }
}

function enviarConfirmacionesTurnos() {
    try {
        $conn = conectarDB();

        // Obtener turnos recién confirmados que no tengan notificación
        $stmt = $conn->prepare("
            SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email,
                   tt.nombre as tramite, o.nombre as oficina
            FROM turnos t
            INNER JOIN usuarios u ON t.id_usuario = u.id
            INNER JOIN tipo_tramites tt ON t.id_tipo_tramite = tt.id
            INNER JOIN oficinas o ON t.id_oficina = o.id
            WHERE t.estado = 'confirmado'
            AND t.id NOT IN (
                SELECT DISTINCT id_turno FROM notificaciones
                WHERE tipo = 'confirmacion'
            )
            AND t.fecha_reserva >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute();
        $turnos_confirmados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($turnos_confirmados as $turno) {
            $mensaje = "¡Buenas noticias! Tu turno para el trámite de " .
                      $turno['tramite'] . " ha sido confirmado." .
                      " Fecha y hora: " . formatearFecha($turno['fecha_hora']) .
                      ". Oficina: " . $turno['oficina'] .
                      ". Número de turno: #" . $turno['numero_turno'] . ".";

            // Guardar notificación en la base de datos
            enviarNotificacion(
                $turno['id_usuario'],
                'Turno Confirmado',
                $mensaje,
                'confirmacion'
            );

            registrarLog('CONFIRMACION_ENVIADA', "Confirmación enviada para turno #{$turno['id']} - {$turno['usuario_email']}");
        }

        return count($turnos_confirmados);
    } catch(PDOException $e) {
        error_log("Error al enviar confirmaciones: " . $e->getMessage());
        return 0;
    }
}

function limpiarNotificacionesViejas() {
    try {
        $conn = conectarDB();

        // Eliminar notificaciones leídas con más de 30 días
        $stmt = $conn->prepare("
            DELETE FROM notificaciones
            WHERE leida = 1
            AND fecha_creacion < DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $eliminadas = $stmt->rowCount();

        registrarLog('LIMPIEZA_NOTIFICACIONES', "Se eliminaron $eliminadas notificaciones viejas");

        return $eliminadas;
    } catch(PDOException $e) {
        error_log("Error al limpiar notificaciones: " . $e->getMessage());
        return 0;
    }
}

function generarReporteDiario() {
    try {
        $conn = conectarDB();

        // Estadísticas del día
        $stats = [];
        $stats['turnos_hoy'] = $conn->query("
            SELECT COUNT(*) as total FROM turnos WHERE DATE(fecha_hora) = CURDATE()
        ")->fetch(PDO::FETCH_ASSOC)['total'];

        $stats['turnos_confirmados_hoy'] = $conn->query("
            SELECT COUNT(*) as total FROM turnos
            WHERE DATE(fecha_hora) = CURDATE() AND estado = 'confirmado'
        ")->fetch(PDO::FETCH_ASSOC)['total'];

        $stats['turnos_atendidos_hoy'] = $conn->query("
            SELECT COUNT(*) as total FROM turnos
            WHERE DATE(fecha_hora) = CURDATE() AND estado = 'atendido'
        ")->fetch(PDO::FETCH_ASSOC)['total'];

        $stats['usuarios_nuevos_hoy'] = $conn->query("
            SELECT COUNT(*) as total FROM usuarios WHERE DATE(fecha_registro) = CURDATE()
        ")->fetch(PDO::FETCH_ASSOC)['total'];

        // Obtener administradores para enviarles el reporte
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE rol = 'admin' AND activo = 1");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($admins as $admin) {
            $mensaje = "Reporte diario del sistema:\n\n" .
                      "• Turnos programados para hoy: {$stats['turnos_hoy']}\n" .
                      "• Turnos confirmados: {$stats['turnos_confirmados_hoy']}\n" .
                      "• Turnos atendidos: {$stats['turnos_atendidos_hoy']}\n" .
                      "• Nuevos usuarios: {$stats['usuarios_nuevos_hoy']}\n\n" .
                      "Generado: " . date('d/m/Y H:i');

            enviarNotificacion(
                $admin['id'],
                'Reporte Diario del Sistema',
                $mensaje,
                'info'
            );
        }

        registrarLog('REPORTE_DIARIO_GENERADO', "Reporte diario enviado a " . count($admins) . " administradores");

        return $stats;
    } catch(PDOException $e) {
        error_log("Error al generar reporte diario: " . $e->getMessage());
        return [];
    }
}

// Ejecutar las notificaciones si se accede directamente al script
if (isset($_GET['ejecutar']) && $_GET['ejecutar'] === 'true') {
    header('Content-Type: application/json');

    $resultados = [
        'recordatorios_enviados' => enviarRecordatoriosTurnos(),
        'confirmaciones_enviadas' => enviarConfirmacionesTurnos(),
        'notificaciones_eliminadas' => limpiarNotificacionesViejas(),
        'reporte_generado' => generarReporteDiario()
    ];

    echo json_encode([
        'success' => true,
        'resultados' => $resultados,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Notificaciones - TrámitesFacil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header text-center">
                        <h3>
                            <i class="fas fa-bell"></i> Sistema de Notificaciones Automáticas
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> Información</h5>
                            <p>Este script gestiona el envío automático de notificaciones a los usuarios.</p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                                        <h5>Recordatorios</h5>
                                        <p class="text-muted">Envía recordatorios de turnos para el día siguiente</p>
                                        <button class="btn btn-warning" onclick="ejecutarFuncion('recordatorios')">
                                            <i class="fas fa-play"></i> Ejecutar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-check fa-3x text-success mb-3"></i>
                                        <h5>Confirmaciones</h5>
                                        <p class="text-muted">Envía confirmaciones de turnos recién aprobados</p>
                                        <button class="btn btn-success" onclick="ejecutarFuncion('confirmaciones')">
                                            <i class="fas fa-play"></i> Ejecutar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-trash fa-3x text-danger mb-3"></i>
                                        <h5>Limpieza</h5>
                                        <p class="text-muted">Elimina notificaciones antiguas leídas</p>
                                        <button class="btn btn-danger" onclick="ejecutarFuncion('limpieza')">
                                            <i class="fas fa-play"></i> Ejecutar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-chart-bar fa-3x text-primary mb-3"></i>
                                        <h5>Reporte Diario</h5>
                                        <p class="text-muted">Genera y envía reportes estadísticos</p>
                                        <button class="btn btn-primary" onclick="ejecutarFuncion('reporte')">
                                            <i class="fas fa-play"></i> Ejecutar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h5><i class="fas fa-cogs"></i> Ejecutar Todas las Funciones</h5>
                                <p class="text-muted">Ejecuta todas las funciones de notificaciones automáticas</p>
                                <button class="btn btn-primary btn-lg w-100" onclick="ejecutarTodo()">
                                    <i class="fas fa-rocket"></i> Ejecutar Todo
                                </button>
                            </div>
                        </div>

                        <div id="resultado" class="mt-4"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function ejecutarFuncion(funcion) {
            mostrarCargando();

            fetch('notificaciones.php?ejecutar=true')
                .then(response => response.json())
                .then(data => {
                    mostrarResultado(data);
                })
                .catch(error => {
                    document.getElementById('resultado').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Error: ${error.message}
                        </div>
                    `;
                });
        }

        function ejecutarTodo() {
            mostrarCargando();

            fetch('notificaciones.php?ejecutar=true')
                .then(response => response.json())
                .then(data => {
                    mostrarResultado(data);
                })
                .catch(error => {
                    document.getElementById('resultado').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Error: ${error.message}
                        </div>
                    `;
                });
        }

        function mostrarCargando() {
            document.getElementById('resultado').innerHTML = `
                <div class="alert alert-info">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p class="mt-2">Ejecutando notificaciones automáticas...</p>
                    </div>
                </div>
            `;
        }

        function mostrarResultado(data) {
            const resultados = data.resultados;

            let html = `
                <div class="alert alert-success">
                    <h5><i class="fas fa-check-circle"></i> Notificaciones Ejecutadas Exitosamente</h5>
                    <p><strong>Fecha:</strong> ${data.timestamp}</p>
                    <hr>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-clock text-warning"></i> <strong>Recordatorios enviados:</strong> ${resultados.recordatorios_enviados}</li>
                        <li><i class="fas fa-check text-success"></i> <strong>Confirmaciones enviadas:</strong> ${resultados.confirmaciones_enviadas}</li>
                        <li><i class="fas fa-trash text-danger"></i> <strong>Notificaciones eliminadas:</strong> ${resultados.notificaciones_eliminadas}</li>
                        <li><i class="fas fa-chart-bar text-primary"></i> <strong>Reporte generado:</strong> ${Object.keys(resultados.reporte_generado).length > 0 ? 'Sí' : 'No'}</li>
                    </ul>
                </div>
            `;

            document.getElementById('resultado').innerHTML = html;
        }
    </script>
</body>
</html>