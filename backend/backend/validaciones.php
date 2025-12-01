<?php
// Funciones de validación y seguridad extendidas

require_once 'config/config_clean.php';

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

    return $dni;
}

// Función para validar teléfono argentino
function validarTelefono($telefono) {
    // Quitar espacios, guiones, paréntesis
    $telefono = preg_replace('/[\s\-\(\)]/', '', $telefono);

    // Verificar formatos comunes argentinos
    $patrones = [
        '/^0?(11|15|)\d{8}$/',          // Buenos Aires
        '/^0?(2[2-9]|3[0-9]|4[0-9])\d{7}$/', // Provincias
        '/^\+54(11|15|[2-9]\d{2})\d{8}$/'  // Internacional
    ];

    foreach ($patrones as $patron) {
        if (preg_match($patron, $telefono)) {
            return true;
        }
    }

    return false;
}

// Función para validar nombre y apellido
function validarNombre($nombre) {
    // Verificar que no esté vacío
    if (empty(trim($nombre))) {
        return false;
    }

    // Verificar longitud
    if (strlen($nombre) < 2 || strlen($nombre) > 100) {
        return false;
    }

    // Permitir letras, espacios, acentos y apóstrofes
    if (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s\'\-]+$/', $nombre)) {
        return false;
    }

    return trim($nombre);
}

// Función para validar contraseña fuerte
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

    // Verificar que no sea una contraseña común
    $contraseñas_comunes = ['password', '12345678', '123456', 'qwerty', 'admin', 'usuario'];
    if (in_array(strtolower($password), $contraseñas_comunes)) {
        $errores[] = "La contraseña es muy común y no segura";
    }

    return [
        'valida' => empty($errores),
        'errores' => $errores
    ];
}

// Función para sanitizar input
function sanitizarInput($input, $tipo = 'string') {
    switch ($tipo) {
        case 'email':
            return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
        case 'int':
            return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'url':
            return filter_var($input, FILTER_SANITIZE_URL);
        case 'string':
        default:
            // Eliminar tags HTML y PHP
            $input = strip_tags($input);
            // Convertir caracteres especiales a entidades HTML
            $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            // Trim
            return trim($input);
    }
}

// Función para validar fecha
function validarFecha($fecha, $formato = 'Y-m-d') {
    $d = DateTime::createFromFormat($formato, $fecha);
    return $d && $d->format($formato) === $fecha;
}

// Función para validar hora
function validarHora($hora, $formato = 'H:i') {
    $d = DateTime::createFromFormat($formato, $hora);
    return $d && $d->format($formato) === $hora;
}

// Función para validar que la fecha no sea pasada
function validarFechaFutura($fecha) {
    if (!validarFecha($fecha)) {
        return false;
    }

    $fecha_ingresada = new DateTime($fecha);
    $hoy = new DateTime();
    $hoy->setTime(0, 0, 0); // Ignorar horas

    return $fecha_ingresada >= $hoy;
}

// Función para validar día hábil (Lunes a Viernes)
function validarDiaHabil($fecha) {
    if (!validarFecha($fecha)) {
        return false;
    }

    $fecha_obj = new DateTime($fecha);
    $dia_semana = (int)$fecha_obj->format('N'); // 1 = Lunes, 7 = Domingo

    return $dia_semana >= 1 && $dia_semana <= 5;
}

// Función para validar horario de atención
function validarHorarioAtencion($hora, $hora_apertura = '08:00', $hora_cierre = '18:00') {
    if (!validarHora($hora)) {
        return false;
    }

    $hora_obj = new DateTime($hora);
    $apertura = new DateTime($hora_apertura);
    $cierre = new DateTime($hora_cierre);

    return $hora_obj >= $apertura && $hora_obj <= $cierre;
}

// Función para limitar intentos de login
function verificarIntentosLogin($email) {
    $max_intentos = 5;
    $tiempo_bloqueo = 900; // 15 minutos

    $archivo_bloqueos = 'temp/bloqueos.json';
    $directorio_temp = dirname($archivo_bloqueos);

    // Crear directorio temp si no existe
    if (!is_dir($directorio_temp)) {
        mkdir($directorio_temp, 0755, true);
    }

    $bloqueos = [];
    if (file_exists($archivo_bloqueos)) {
        $bloqueos = json_decode(file_get_contents($archivo_bloqueos), true) ?: [];
    }

    $email_key = md5(strtolower($email));
    $ahora = time();

    // Verificar si el email está bloqueado
    if (isset($bloqueos[$email_key])) {
        $datos_bloqueo = $bloqueos[$email_key];

        // Si pasó el tiempo de bloqueo, limpiar
        if ($ahora - $datos_bloqueo['ultimo_intento'] > $tiempo_bloqueo) {
            unset($bloqueos[$email_key]);
            file_put_contents($archivo_bloqueos, json_encode($bloqueos));
        } else {
            // Si superó los intentos máximos y aún está en tiempo de bloqueo
            if ($datos_bloqueo['intentos'] >= $max_intentos) {
                $tiempo_restante = $tiempo_bloqueo - ($ahora - $datos_bloqueo['ultimo_intento']);
                $minutos_restantes = ceil($tiempo_restante / 60);

                return [
                    'permitido' => false,
                    'mensaje' => "Demasiados intentos fallidos. Intenta nuevamente en $minutos_restantes minutos."
                ];
            }
        }
    }

    return ['permitido' => true];
}

// Función para registrar intento fallido de login
function registrarIntentoFallido($email) {
    $archivo_bloqueos = 'temp/bloqueos.json';

    $bloqueos = [];
    if (file_exists($archivo_bloqueos)) {
        $bloqueos = json_decode(file_get_contents($archivo_bloqueos), true) ?: [];
    }

    $email_key = md5(strtolower($email));
    $ahora = time();

    if (!isset($bloqueos[$email_key])) {
        $bloqueos[$email_key] = [
            'intentos' => 0,
            'primer_intento' => $ahora,
            'ultimo_intento' => $ahora
        ];
    }

    $bloqueos[$email_key]['intentos']++;
    $bloqueos[$email_key]['ultimo_intento'] = $ahora;

    file_put_contents($archivo_bloqueos, json_encode($bloqueos));
}

// Función para limpiar intentos fallidos después de login exitoso
function limpiarIntentosFallidos($email) {
    $archivo_bloqueos = 'temp/bloqueos.json';

    $bloqueos = [];
    if (file_exists($archivo_bloqueos)) {
        $bloqueos = json_decode(file_get_contents($archivo_bloqueos), true) ?: [];
    }

    $email_key = md5(strtolower($email));
    if (isset($bloqueos[$email_key])) {
        unset($bloqueos[$email_key]);
        file_put_contents($archivo_bloqueos, json_encode($bloqueos));
    }
}

// Función para detectar posibles ataques
function detectarAtaque($data) {
    $patrones_sospechosos = [
        '/union\s+select/i',
        '/select\s+.*\s+from/i',
        '/insert\s+into/i',
        '/update\s+.*\s+set/i',
        '/delete\s+from/i',
        '/drop\s+table/i',
        '/create\s+table/i',
        '/alter\s+table/i',
        '/exec\s*\(/i',
        '/eval\s*\(/i',
        '/system\s*\(/i',
        '/passthru\s*\(/i',
        '/shell_exec\s*\(/i',
        '/<script[^>]*>.*?<\/script>/i',
        '/javascript:/i',
        '/on\w+\s*=/i'
    ];

    foreach ($patrones_sospechosos as $patron) {
        if (preg_match($patron, $data)) {
            return true;
        }
    }

    return false;
}

// Función para sanitizar y validar datos completos
function procesarInput($input, $reglas) {
    $resultados = [];
    $errores = [];

    foreach ($reglas as $campo => $regla) {
        $valor = $input[$campo] ?? '';

        // Verificar campo requerido
        if (isset($regla['requerido']) && $regla['requerido'] && empty(trim($valor))) {
            $errores[$campo] = "El campo $campo es requerido";
            continue;
        }

        if (!empty($valor)) {
            // Sanitizar según tipo
            $tipo = $regla['tipo'] ?? 'string';
            $valor_sanitizado = sanitizarInput($valor, $tipo);

            // Validaciones específicas
            if (isset($regla['validacion'])) {
                $funcion_validacion = $regla['validacion'];
                if (is_callable($funcion_validacion)) {
                    $validacion = $funcion_validacion($valor_sanitizado);
                    if (!$validacion) {
                        $errores[$campo] = $regla['mensaje_error'] ?? "El campo $campo no es válido";
                    }
                }
            }

            // Validaciones adicionales comunes
            if (isset($regla['min longitud']) && strlen($valor_sanitizado) < $regla['min longitud']) {
                $errores[$campo] = "El campo $campo debe tener al menos {$regla['min longitud']} caracteres";
            }

            if (isset($regla['max longitud']) && strlen($valor_sanitizado) > $regla['max longitud']) {
                $errores[$campo] = "El campo $campo no puede tener más de {$regla['max longitud']} caracteres";
            }

            $resultados[$campo] = $valor_sanitizado;
        } else {
            $resultados[$campo] = '';
        }
    }

    return [
        'datos' => $resultados,
        'errores' => $errores,
        'exito' => empty($errores)
    ];
}
?>