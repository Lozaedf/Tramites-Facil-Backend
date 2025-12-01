<?php
// Router principal - Enruta las peticiones a los módulos correspondientes

require_once 'backend/config/config_clean.php';

// Obtener la ruta solicitada
$ruta = $_GET['ruta'] ?? 'index';
$ruta = limpiarDatos($ruta);

// Definir rutas válidas
$rutas_validas = [
    'index' => 'index.php',
    'login' => 'backend/login.php',
    'register' => 'backend/register.php',
    'logout' => 'backend/logout.php',
    'dashboard' => 'backend/dashboard_completo.php',
    'reservar_turno' => 'backend/reservar_turno.php',
    'tramites' => 'tramites.php',
    'instalar' => 'instalar.php',
    'landing' => 'landing.php'
];

// Verificar si es una ruta de admin
if (strpos($ruta, 'admin/') === 0) {
    $ruta_valida = 'backend/' . $ruta . '.php';
    if (file_exists($ruta_valida)) {
        include $ruta_valida;
    } else {
        include 'backend/error_pages/404.php';
    }
} elseif (isset($rutas_validas[$ruta])) {
    include $rutas_validas[$ruta];
} else {
    // Verificar si es un archivo PHP directo en frontend
    if (file_exists($ruta . '.php')) {
        include $ruta . '.php';
    } else {
        include 'backend/error_pages/404.php';
    }
}
?>