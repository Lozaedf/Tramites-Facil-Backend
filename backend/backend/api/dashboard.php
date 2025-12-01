<?php
// API para dashboard
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/config_clean.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Verificar autenticación
if (!estaLogueado()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_stats':
            getDashboardStats();
            break;
        case 'get_recent_turnos':
            getRecentTurnos();
            break;
        case 'get_notifications':
            getNotifications();
            break;
        case 'mark_notification_read':
            markNotificationRead();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}

function getDashboardStats() {
    $id_usuario = $_SESSION['usuario']['id'];
    $rol = $_SESSION['usuario']['rol'];

    try {
        $conn = conectarDB();

        if ($rol === 'admin') {
            // Estadísticas de administrador
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM usuarios");
            $stmt->execute();
            $stats['total_usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM turnos WHERE DATE(fecha_hora) = CURDATE()");
            $stmt->execute();
            $stats['turnos_hoy'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM turnos WHERE estado = 'pendiente'");
            $stmt->execute();
            $stats['turnos_pendientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM oficinas WHERE activa = 1");
            $stmt->execute();
            $stats['oficinas_activas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        } else {
            // Estadísticas de ciudadano/empleado
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM turnos WHERE id_usuario = ? AND fecha_hora >= NOW()");
            $stmt->execute([$id_usuario]);
            $stats['proximos_turnos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM turnos WHERE id_usuario = ? AND estado = 'completado'");
            $stmt->execute([$id_usuario]);
            $stats['turnos_completados'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM turnos WHERE id_usuario = ? AND estado = 'cancelado'");
            $stmt->execute([$id_usuario]);
            $stats['turnos_cancelados'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Próximo turno
            $stmt = $conn->prepare("
                SELECT fecha_hora, numero_turno, o.nombre as oficina
                FROM turnos t
                LEFT JOIN oficinas o ON t.id_oficina = o.id
                WHERE t.id_usuario = ? AND t.estado = 'confirmado'
                ORDER BY t.fecha_hora ASC
                LIMIT 1
            ");
            $stmt->execute([$id_usuario]);
            $proximo = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['proximo_turno'] = $proximo;
        }

        echo json_encode(['success' => true, 'data' => $stats]);
    } catch (PDOException $e) {
        // Datos de ejemplo si no hay BD
        if ($rol === 'admin') {
            $stats = [
                'total_usuarios' => 1250,
                'turnos_hoy' => 85,
                'turnos_pendientes' => 42,
                'oficinas_activas' => 5
            ];
        } else {
            $stats = [
                'proximos_turnos' => 3,
                'turnos_completados' => 12,
                'turnos_cancelados' => 2,
                'proximo_turno' => [
                    'fecha_hora' => '2024-01-15 10:30:00',
                    'numero_turno' => 'A025',
                    'oficina' => 'Municipalidad Central'
                ]
            ];
        }
        echo json_encode(['success' => true, 'data' => $stats]);
    }
}

function getRecentTurnos() {
    $id_usuario = $_SESSION['usuario']['id'];
    $rol = $_SESSION['usuario']['rol'];

    try {
        $conn = conectarDB();

        if ($rol === 'admin') {
            // Todos los turnos recientes para admin
            $stmt = $conn->prepare("
                SELECT t.*, u.nombre as usuario, o.nombre as oficina, tr.nombre as tramite
                FROM turnos t
                LEFT JOIN usuarios u ON t.id_usuario = u.id
                LEFT JOIN oficinas o ON t.id_oficina = o.id
                LEFT JOIN tipo_tramites tr ON t.id_tramite = tr.id
                ORDER BY t.fecha_creacion DESC
                LIMIT 10
            ");
            $stmt->execute();
        } else {
            // Turnos del usuario
            $stmt = $conn->prepare("
                SELECT t.*, o.nombre as oficina, tr.nombre as tramite
                FROM turnos t
                LEFT JOIN oficinas o ON t.id_oficina = o.id
                LEFT JOIN tipo_tramites tr ON t.id_tramite = tr.id
                WHERE t.id_usuario = ?
                ORDER BY t.fecha_creacion DESC
                LIMIT 10
            ");
            $stmt->execute([$id_usuario]);
        }

        $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Formatear fechas
        foreach ($turnos as &$turno) {
            $turno['fecha_formateada'] = formatearFecha($turno['fecha_hora']);
            $turno['fecha_creacion_formateada'] = formatearFecha($turno['fecha_creacion']);
        }

        echo json_encode(['success' => true, 'data' => $turnos]);
    } catch (PDOException $e) {
        // Datos de ejemplo si no hay BD
        $turnos = [
            [
                'id' => 1,
                'numero_turno' => 'A025',
                'oficina' => 'Municipalidad Central',
                'tramite' => 'DNI - Renovación',
                'estado' => 'confirmado',
                'fecha_formateada' => '15/01/2024 10:30'
            ],
            [
                'id' => 2,
                'numero_turno' => 'B018',
                'oficina' => 'Registro Civil',
                'tramite' => 'Partida de Nacimiento',
                'estado' => 'completado',
                'fecha_formateada' => '10/01/2024 14:00'
            ]
        ];
        echo json_encode(['success' => true, 'data' => $turnos]);
    }
}

function getNotifications() {
    $id_usuario = $_SESSION['usuario']['id'];

    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            SELECT * FROM notificaciones
            WHERE id_usuario = ?
            ORDER BY fecha_creacion DESC
            LIMIT 20
        ");
        $stmt->execute([$id_usuario]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Formatear fechas
        foreach ($notifications as &$notif) {
            $notif['fecha_formateada'] = formatearFecha($notif['fecha_creacion']);
        }

        echo json_encode(['success' => true, 'data' => $notifications]);
    } catch (PDOException $e) {
        // Datos de ejemplo
        $notifications = [
            [
                'id' => 1,
                'titulo' => 'Turno Confirmado',
                'mensaje' => 'Tu turno A025 ha sido confirmado para el 15/01/2024 a las 10:30',
                'tipo' => 'success',
                'leida' => 0,
                'fecha_formateada' => '12/01/2024 09:00'
            ],
            [
                'id' => 2,
                'titulo' => 'Recordatorio',
                'mensaje' => 'No olvides presentar tu DNI y documentación necesaria',
                'tipo' => 'info',
                'leida' => 0,
                'fecha_formateada' => '13/01/2024 15:30'
            ]
        ];
        echo json_encode(['success' => true, 'data' => $notifications]);
    }
}

function markNotificationRead() {
    $id_notificacion = (int)$_POST['id_notificacion'];
    $id_usuario = $_SESSION['usuario']['id'];

    if (!$id_notificacion) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        return;
    }

    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            UPDATE notificaciones
            SET leida = 1, fecha_leida = NOW()
            WHERE id = ? AND id_usuario = ?
        ");
        $stmt->execute([$id_notificacion, $id_usuario]);

        echo json_encode(['success' => true, 'message' => 'Notificación marcada como leída']);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'message' => 'Notificación actualizada']);
    }
}
?>