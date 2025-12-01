<?php
require_once 'config/config_clean.php';

if (estaLogueado()) {
    registrarLog('LOGOUT', "Usuario deslogueado: " . $_SESSION['usuario']['email']);
}

session_destroy();
header('Location: /moyano/');
exit;
?>