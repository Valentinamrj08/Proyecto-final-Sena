<?php

function iniciarSesionApp(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function tokenCsrf(): string
{
    iniciarSesionApp();

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validarTokenCsrf(?string $token): bool
{
    iniciarSesionApp();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function exigirRol(string $rol, string $rutaVistas = ''): void
{
    iniciarSesionApp();

    if (!isset($_SESSION['usuario_id'], $_SESSION['usuario_rol'])) {
        header('Location: ' . $rutaVistas . 'login.php');
        exit();
    }

    if ($_SESSION['usuario_rol'] !== $rol) {
        $vista = $_SESSION['usuario_rol'] === 'admin' ? 'admin.php' : 'cliente.php';
        header('Location: ' . $rutaVistas . $vista);
        exit();
    }
}

iniciarSesionApp();
