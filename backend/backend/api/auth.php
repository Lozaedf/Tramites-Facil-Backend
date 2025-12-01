<?php
// API de autenticación
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config_clean.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'login':
            handleLogin();
            break;
        case 'register':
            handleRegister();
            break;
        case 'logout':
            handleLogout();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}

function handleLogin() {
    $email = limpiarDatos($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Complete todos los campos']);
        return;
    }

    try {
        $conn = conectarDB();
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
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
                'user' => [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'email' => $usuario['email'],
                    'rol' => $usuario['rol']
                ],
                'redirect' => '/moyano/frontend/dashboard.html'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Email o contraseña incorrectos']);
            registrarLog('LOGIN_FALLIDO', "Intento fallido: $email");
        }
    } catch(PDOException $e) {
        error_log("Error en login: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error del sistema']);
    }
}

function handleRegister() {
    $nombre = limpiarDatos($_POST['nombre'] ?? '');
    $email = limpiarDatos($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $dni = limpiarDatos($_POST['dni'] ?? '');
    $telefono = limpiarDatos($_POST['telefono'] ?? '');

    // Validaciones
    if ($password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Las contraseñas no coinciden']);
        return;
    }

    $passwordValidation = validarPassword($password);
    if (!$passwordValidation['valida']) {
        echo json_encode(['success' => false, 'message' => implode(', ', $passwordValidation['errores'])]);
        return;
    }

    if (!validarEmail($email)) {
        echo json_encode(['success' => false, 'message' => 'Email inválido']);
        return;
    }

    if (!validarDNI($dni)) {
        echo json_encode(['success' => false, 'message' => 'DNI inválido']);
        return;
    }

    try {
        $conn = conectarDB();

        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
            return;
        }

        // Verificar si el DNI ya existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE dni = ?");
        $stmt->execute([$dni]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'El DNI ya está registrado']);
            return;
        }

        // Insertar nuevo usuario
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, dni, telefono, rol) VALUES (?, ?, ?, ?, ?, 'ciudadano')");
        $stmt->execute([$nombre, $email, $password_hash, $dni, $telefono]);

        registrarLog('REGISTRO', "Nuevo usuario registrado: $email");

        echo json_encode([
            'success' => true,
            'message' => 'Registro exitoso. Ahora puedes iniciar sesión',
            'redirect' => '/moyano/frontend/login.html'
        ]);
    } catch(PDOException $e) {
        error_log("Error en registro: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error del sistema']);
    }
}

function handleLogout() {
    if (estaLogueado()) {
        registrarLog('LOGOUT', "Usuario deslogueado: " . $_SESSION['usuario']['email']);
    }

    session_destroy();
    echo json_encode([
        'success' => true,
        'message' => 'Sesión cerrada',
        'redirect' => '/moyano/frontend/index.html'
    ]);
}
?>