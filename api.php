<?php
/**
 * Router Principal API - Separado completamente del frontend
 * Solo maneja peticiones a endpoints del backend
 */

// Habilitar reporte de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '128M'); // Limitar memoria para evitar errores

// Configuración básica
define('APP_URL', 'http://localhost/moyano/');
define('APP_NAME', 'TrámitesFacil');

// Función simple para limpiar datos sin dependencias
function limpiarDatos($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Obtener el endpoint solicitado
$endpoint = $_GET['endpoint'] ?? null;

if (!$endpoint) {
    // Si no hay endpoint, servir el frontend principal
    if (file_exists('frontend/index.html')) {
        include 'frontend/index.html';
    } else {
        http_response_code(404);
        echo '<h1>TrámitesFacil - Página no encontrada</h1>';
    }
    exit;
}

// Limpiar el endpoint
$endpoint = limpiarDatos($endpoint);

// Mapeo de endpoints a archivos del backend
$routes = [
    // Autenticación
    'auth/login' => 'backend/api/auth.php',
    'auth/register' => 'backend/api/auth.php',
    'auth/logout' => 'backend/api/auth.php',
    'auth/check' => 'backend/api/auth.php',

    // Dashboard
    'dashboard/stats' => 'backend/api/dashboard.php',
    'dashboard/turnos' => 'backend/api/turnos.php',

    // Trámites
    'tramites/list' => 'backend/api/tramites.php',
    'turnos/reservar' => 'backend/api/turnos.php',
    'turnos/consultar' => 'backend/api/turnos.php',

    // Admin
    'admin/usuarios' => 'backend/api/admin.php',
    'admin/oficinas' => 'backend/api/admin.php',
    'admin/config' => 'backend/api/admin.php'
];

// Verificar si el endpoint existe
if (isset($routes[$endpoint])) {
    // Configurar headers para API
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    // Incluir el archivo del endpoint
    if (file_exists($routes[$endpoint])) {
        include $routes[$endpoint];
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Endpoint no disponible']);
    }
} else {
    // Endpoint no encontrado
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint no encontrado']);
}
?>