<?php
require_once __DIR__ . '/configuraciones/auth.php';
if (isset($_SESSION['usuario_rol'])) {
    header('Location: vistas/' . ($_SESSION['usuario_rol'] === 'admin' ? 'admin.php' : 'cliente.php'));
    exit();
}
header('Location: vistas/login.php');
exit();
