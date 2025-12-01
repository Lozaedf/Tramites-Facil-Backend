<?php
// API para verificar estado de autenticación
header('Content-Type: application/json');

require_once '../config/config_clean.php';

if (estaLogueado()) {
    echo json_encode([
        'authenticated' => true,
        'user' => [
            'id' => $_SESSION['usuario']['id'],
            'nombre' => $_SESSION['usuario']['nombre'],
            'email' => $_SESSION['usuario']['email'],
            'rol' => $_SESSION['usuario']['rol'],
            'dni' => $_SESSION['usuario']['dni']
        ]
    ]);
} else {
    echo json_encode(['authenticated' => false]);
}
?>