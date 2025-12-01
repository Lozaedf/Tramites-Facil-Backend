<?php
// API para gestión de turnos
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/config_clean.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Verificar autenticación para todas las rutas excepto GET de oficinas y tramites
if (!estaLogueado() && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_oficinas':
            getOficinas();
            break;
        case 'get_tramites':
            getTramites();
            break;
        case 'get_turnos_usuario':
            getTurnosUsuario();
            break;
        case 'reservar':
            reservarTurno();
            break;
        case 'cancelar':
            cancelarTurno();
            break;
        case 'get_disponibilidad':
            getDisponibilidad();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}

function getOficinas() {
    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("SELECT * FROM oficinas WHERE activa = 1 ORDER BY nombre");
        $stmt->execute();
        $oficinas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $oficinas]);
    } catch (PDOException $e) {
        // Datos de ejemplo si no hay BD
        $oficinas = [
            ['id' => 1, 'nombre' => 'Municipalidad Central', 'direccion' => 'Av. Principal 123, Centro', 'telefono' => '351-1234567'],
            ['id' => 2, 'nombre' => 'Oficina de Registro Civil', 'direccion' => 'Calle San Martín 456', 'telefono' => '351-2345678'],
            ['id' => 3, 'nombre' => 'Centro de Atención Vecinal Norte', 'direccion' => 'Av. Donato Álvarez 789', 'telefono' => '351-3456789']
        ];
        echo json_encode(['success' => true, 'data' => $oficinas]);
    }
}

function getTramites() {
    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("SELECT * FROM tipo_tramites WHERE activo = 1 ORDER BY nombre");
        $stmt->execute();
        $tramites = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $tramites]);
    } catch (PDOException $e) {
        // Datos de ejemplo si no hay BD
        $tramites = [
            ['id' => 1, 'nombre' => 'DNI - Renovación', 'descripcion' => 'Renovación de DNI para mayores de 16 años', 'costo' => 450.00],
            ['id' => 2, 'nombre' => 'Partida de Nacimiento', 'descripcion' => 'Obtención de partida de nacimiento', 'costo' => 150.00],
            ['id' => 3, 'nombre' => 'Licencia de Conducir', 'descripcion' => 'Renovación de licencia de conducir', 'costo' => 850.00]
        ];
        echo json_encode(['success' => true, 'data' => $tramites]);
    }
}

function getTurnosUsuario() {
    $id_usuario = $_SESSION['usuario']['id'];

    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            SELECT t.*, o.nombre as oficina, tr.nombre as tramite
            FROM turnos t
            LEFT JOIN oficinas o ON t.id_oficina = o.id
            LEFT JOIN tipo_tramites tr ON t.id_tramite = tr.id
            WHERE t.id_usuario = ? AND t.fecha_hora >= NOW()
            ORDER BY t.fecha_hora ASC
        ");
        $stmt->execute([$id_usuario]);
        $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $turnos]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'data' => []]);
    }
}

function reservarTurno() {
    $id_oficina = (int)$_POST['id_oficina'];
    $id_tramite = (int)$_POST['id_tramite'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $id_usuario = $_SESSION['usuario']['id'];

    if (!$id_oficina || !$id_tramite || !$fecha || !$hora) {
        echo json_encode(['success' => false, 'message' => 'Complete todos los campos']);
        return;
    }

    try {
        $conn = conectarDB();
        $fecha_hora = $fecha . ' ' . $hora . ':00';

        // Verificar disponibilidad
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count FROM turnos
            WHERE id_oficina = ? AND fecha_hora = ? AND estado != 'cancelado'
        ");
        $stmt->execute([$id_oficina, $fecha_hora]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($count > 0) {
            echo json_encode(['success' => false, 'message' => 'El turno ya está ocupado']);
            return;
        }

        // Generar número de turno
        $numero_turno = generarNumeroTurno($id_oficina, $fecha);

        // Reservar turno
        $stmt = $conn->prepare("
            INSERT INTO turnos (id_usuario, id_oficina, id_tramite, fecha_hora, numero_turno, estado, fecha_creacion)
            VALUES (?, ?, ?, ?, ?, 'confirmado', NOW())
        ");
        $stmt->execute([$id_usuario, $id_oficina, $id_tramite, $fecha_hora, $numero_turno]);

        // Enviar notificación
        enviarNotificacion($id_usuario, 'Turno Confirmado', "Tu turno #$numero_turno ha sido reservado para el $fecha a las $hora");

        registrarLog('TURNO_RESERVADO', "Turno #$numero_turno reservado para usuario " . $_SESSION['usuario']['email']);

        echo json_encode([
            'success' => true,
            'message' => 'Turno reservado exitosamente',
            'data' => [
                'numero_turno' => $numero_turno,
                'fecha' => $fecha,
                'hora' => $hora
            ]
        ]);
    } catch (PDOException $e) {
        error_log("Error al reservar turno: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al reservar el turno']);
    }
}

function cancelarTurno() {
    $id_turno = (int)$_POST['id_turno'];
    $id_usuario = $_SESSION['usuario']['id'];
    $motivo = limpiarDatos($_POST['motivo'] ?? '');

    if (!$id_turno) {
        echo json_encode(['success' => false, 'message' => 'ID de turno inválido']);
        return;
    }

    try {
        $conn = conectarDB();

        // Verificar que el turno pertenece al usuario
        $stmt = $conn->prepare("SELECT id FROM turnos WHERE id = ? AND id_usuario = ?");
        $stmt->execute([$id_turno, $id_usuario]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Turno no encontrado']);
            return;
        }

        // Cancelar turno
        $stmt = $conn->prepare("
            UPDATE turnos
            SET estado = 'cancelado', motivo_cancelacion = ?, fecha_cancelacion = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$motivo, $id_turno]);

        registrarLog('TURNO_CANCELADO', "Turno #$id_turno cancelado por usuario " . $_SESSION['usuario']['email']);

        echo json_encode(['success' => true, 'message' => 'Turno cancelado exitosamente']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al cancelar el turno']);
    }
}

function getDisponibilidad() {
    $id_oficina = (int)$_GET['id_oficina'];
    $fecha = $_GET['fecha'];

    if (!$id_oficina || !$fecha) {
        echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
        return;
    }

    try {
        $conn = conectarDB();

        // Obtener horarios ocupados
        $stmt = $conn->prepare("
            SELECT TIME(fecha_hora) as hora
            FROM turnos
            WHERE id_oficina = ? AND DATE(fecha_hora) = ? AND estado != 'cancelado'
        ");
        $stmt->execute([$id_oficina, $fecha]);
        $ocupados = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Generar horarios disponibles (ejemplo: 8:00 a 16:00 cada 30 minutos)
        $disponibles = [];
        for ($hora = 8; $hora < 17; $hora++) {
            for ($min = 0; $min < 60; $min += 30) {
                $time = sprintf('%02d:%02d', $hora, $min);
                if (!in_array($time, $ocupados)) {
                    $disponibles[] = $time;
                }
            }
        }

        echo json_encode(['success' => true, 'data' => $disponibles]);
    } catch (PDOException $e) {
        // Horarios de ejemplo si no hay BD
        $disponibles = ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30'];
        echo json_encode(['success' => true, 'data' => $disponibles]);
    }
}
?>