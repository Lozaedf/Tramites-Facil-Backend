<?php
require_once 'config/config_clean.php';

// Headers para API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (estaLogueado()) {
    echo json_encode([
        'success' => true,
        'message' => 'Usuario ya logueado',
        'user' => $_SESSION['usuario']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true) ?? $_POST;

    $email = limpiarDatos($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $token = $data['csrf_token'] ?? '';

    if (!validarToken($token)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Error de seguridad. Intente nuevamente.']);
        exit;
    }

    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($password, $usuario['password'])) {
            $_SESSION['usuario'] = [
                'id' => $usuario['id'],
                'nombre' => $usuario['nombre'],
                'email' => $usuario['email'],
                'rol' => $usuario['rol'],
                'dni' => $usuario['dni']
            ];

            registrarLog('LOGIN', "Usuario logueado: $email");

            echo json_encode([
                'success' => true,
                'message' => 'Login exitoso',
                'user' => $_SESSION['usuario']
            ]);
        } else {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Email o contraseña incorrectos'
            ]);
            registrarLog('LOGIN_FALLIDO', "Intento fallido: $email");
        }
    } catch(PDOException $e) {
        error_log("Error en login: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error del sistema. Intente más tarde.'
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido'
    ]);
}
?>