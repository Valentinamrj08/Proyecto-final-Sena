<?php
/**
 * Punto de entrada principal de la aplicación.
 * Redirige según el rol de la sesión activa o envía al inicio de sesión.
 */
require_once __DIR__ . '/configuraciones/auth.php';

if (isset($_SESSION['usuario_rol'])) {
    header('Location: vistas/' . ($_SESSION['usuario_rol'] === 'admin' ? 'admin.php' : 'cliente.php'));
    exit();
}

header('Location: vistas/login.php');
exit();
