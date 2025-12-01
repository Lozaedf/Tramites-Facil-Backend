<?php
// Configuración de la aplicación - Versión Limpia
define('DB_HOST', 'localhost');
define('DB_NAME', 'tramites_facil');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'TrámitesFacil');
define('APP_URL', 'http://localhost/moyano/');

// Configuración de sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Cambiar a 1 en producción con HTTPS

// Configuración de zona horaria
date_default_timezone_set('America/Argentina/Cordoba');

// Función para conectar a la base de datos
function conectarDB() {
    try {
        $conn = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    } catch(PDOException $e) {
        error_log("Error de conexión: " . $e->getMessage());
        // Lanzar excepción permite que el sistema continúe en modo demo
        throw new Exception("No se pudo conectar a la base de datos");
    }
}

// Iniciar sesión
session_start();

// Funciones de seguridad
function esAdmin() {
    return isset($_SESSION['usuario']) && isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'admin';
}

function esEmpleado() {
    return isset($_SESSION['usuario']) && isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'empleado';
}

function esCiudadano() {
    return isset($_SESSION['usuario']) && isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'ciudadano';
}

function estaLogueado() {
    return isset($_SESSION['usuario']);
}

// Función para generar token CSRF
function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Función para validar token CSRF
function validarToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Función para limpiar datos de entrada
function limpiarDatos($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Función para validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Función para generar número de turno
function generarNumeroTurno($id_oficina, $fecha) {
    // Contar turnos existentes para esa oficina y fecha
    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total FROM turnos
            WHERE id_oficina = ? AND DATE(fecha_hora) = DATE(?)
        ");
        $stmt->execute([$id_oficina, $fecha]);
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Generar número de turno (3 dígitos)
        return str_pad($total + 1, 3, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        // Si no hay conexión, generar número aleatorio
        return str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT);
    }
}

// Función para formatear fecha
function formatearFecha($fecha, $formato = 'd/m/Y H:i') {
    $fecha_obj = new DateTime($fecha);
    return $fecha_obj->format($formato);
}

// Función para calcular días hábiles
function calcularDiasHabiles($fecha_inicial, $dias) {
    $fecha = new DateTime($fecha_inicial);
    $dias_agregados = 0;

    while ($dias_agregados < $dias) {
        $fecha->add(new DateInterval('P1D'));
        if ($fecha->format('N') != '6' && $fecha->format('N') != '7') {
            $dias_agregados++;
        }
    }

    return $fecha->format('Y-m-d');
}

// Función para enviar notificaciones
function enviarNotificacion($id_usuario, $titulo, $mensaje, $tipo = 'info') {
    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            INSERT INTO notificaciones (id_usuario, titulo, mensaje, tipo, fecha_creacion, leida)
            VALUES (?, ?, ?, ?, NOW(), 0)
        ");
        $stmt->execute([$id_usuario, $titulo, $mensaje, $tipo]);
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar notificación: " . $e->getMessage());
        return false;
    }
}

// Función para registrar logs del sistema
function registrarLog($accion, $detalles = '') {
    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("
            INSERT INTO logs_sistema (accion, detalles, ip_address, fecha_registro)
            VALUES (?, ?, ?, NOW())
        ");
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt->execute([$accion, $detalles, $ip_address]);
    } catch (Exception $e) {
        error_log("Error al registrar log: " . $e->getMessage());
    }
}

// Función para validar contraseña
function validarPassword($password) {
    $errores = [];

    if (strlen($password) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errores[] = "La contraseña debe contener al menos una mayúscula";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errores[] = "La contraseña debe contener al menos una minúscula";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errores[] = "La contraseña debe contener al menos un número";
    }

    return [
        'valida' => empty($errores),
        'errores' => $errores
    ];
}

// Función para validar DNI argentino
function validarDNI($dni) {
    // Quitar espacios, guiones y puntos
    $dni = preg_replace('/[\s.-]/', '', $dni);

    // Verificar que sea numérico y tenga entre 7 y 8 dígitos
    if (!is_numeric($dni) || strlen($dni) < 7 || strlen($dni) > 8) {
        return false;
    }

    // Verificar que no sea todo el mismo número
    if (preg_match('/^(\d)\1*$/', $dni)) {
        return false;
    }

    return true;
}

// Función para validar teléfono argentino
function validarTelefono($telefono) {
    // Quitar espacios, guiones y paréntesis
    $telefono = preg_replace('/[\s\-\(\)]/', '', $telefono);

    // Expresión regular para teléfonos argentinos
    $patron = '/^0?(11|15)\d{8}$|^0?(2[2-9]|3[0-9])\d{7,8}$/';

    return preg_match($patron, $telefono);
}

// Función para sanitizar uploads
function sanitizarNombreArchivo($nombre) {
    // Elimina caracteres no deseados
    $nombre = preg_replace('/[^a-zA-Z0-9.-_]/', '', $nombre);

    // Convierte a minúsculas y reemplaza espacios con guiones
    return strtolower(str_replace(' ', '-', $nombre));
}

// Constantes de configuración adicionales
define('UPLOAD_MAX_SIZE', 5242880); // 5MB
define('UPLOAD_DIR', 'uploads/');
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// Función para manejar upload de archivos
function manejarUpload($file, $directorio = 'uploads/') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error al subir el archivo'];
    }

    // Validar tipo de archivo
    $nombre_archivo = $file['name'];
    $extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));

    if (!in_array($extension, ALLOWED_FILE_TYPES)) {
        return ['success' => false, 'message' => 'Tipo de archivo no permitido'];
    }

    // Validar tamaño
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'El archivo es demasiado grande'];
    }

    // Sanitizar nombre
    $nombre_sanitizado = sanitizarNombreArchivo($nombre_archivo);
    $ruta_destino = $directorio . $nombre_sanitizado . '_' . time() . '.' . $extension;

    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $ruta_destino)) {
        return ['success' => true, 'message' => 'Archivo subido correctamente', 'ruta' => $ruta_destino];
    } else {
        return ['success' => false, 'message' => 'Error al mover el archivo'];
    }
}

// Configuración de CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Configuración para entorno de desarrollo o producción
if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    define('DEBUG', false);
} else {
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    define('DEBUG', true);
}
?>