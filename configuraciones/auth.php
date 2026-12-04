<?php

/**
 * Inicia la sesión de PHP aplicando configuraciones de seguridad en las cookies,
 * siempre y cuando no haya una sesión ya activa.
 */
function iniciarSesionApp(): void 
{
    // Verifica si la sesión aún no ha sido iniciada
    if (session_status() === PHP_SESSION_NONE) {
        // Configura los parámetros de seguridad para la cookie de sesión
        session_set_cookie_params([
            'httponly' => true, // Impide el acceso a la cookie mediante JavaScript (mitiga ataques XSS)
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // Envía la cookie solo sobre HTTPS si está activo
            'samesite' => 'Lax', // Protege parcialmente contra ataques CSRF en peticiones entre sitios
        ]);
        
        // Inicia o reanuda la sesión actual
        session_start();
    }
}

/**
 * Genera y almacena un token CSRF único en la sesión actual, o devuelve el existente.
 * 
 * @return string El token CSRF en formato hexadecimal (64 caracteres).
 */
function tokenCsrf(): string 
{
    // Asegura que la sesión esté activa antes de leer o escribir en $_SESSION
    iniciarSesionApp();
    
    // Si no existe un token generado previamente, crea uno criptográficamente seguro
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Valida si el token CSRF enviado por el usuario coincide con el almacenado en la sesión.
 * 
 * @param string|null $token El token recibido desde el formulario o petición.
 * @return bool True si el token es válido, false en caso contrario.
 */
function validarTokenCsrf(?string $token): bool 
{
    iniciarSesionApp();
    
    // Verifica que sea una cadena, que exista el token en sesión y los compara de forma segura
    // (hash_equals evita ataques de temporización o timing attacks)
    return is_string($token) 
        && isset($_SESSION['csrf_token']) 
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Restringe el acceso a una página verificando que el usuario esté autenticado
 * y tenga el rol requerido. Redirige si no cumple con los requisitos.
 * 
 * @param string $rol El rol requerido para acceder a la vista (ej. 'admin', 'cliente').
 * @param string $rutaVistas Prefijo opcional para la ruta de redirección (ej. '../vistas/').
 */
function exigirRol(string $rol, string $rutaVistas = ''): void 
{
    iniciarSesionApp();
    
    // Si no existen las variables de sesión del usuario, se asume que no ha iniciado sesión
    if (!isset($_SESSION['usuario_id'], $_SESSION['usuario_rol'])) {
        header('Location: ' . $rutaVistas . 'login.php');
        exit(); // Detiene la ejecución del script tras redirigir
    }
    
    // Si el usuario está autenticado pero su rol no coincide con el exigido
    if ($_SESSION['usuario_rol'] !== $rol) {
        // Determina la vista correspondiente según su rol actual y lo redirige allí
        $vista = $_SESSION['usuario_rol'] === 'admin' ? 'admin.php' : 'cliente.php';
        header('Location: ' . $rutaVistas . $vista);
        exit();
    }
}

// Ejecuta la inicialización de la sesión automáticamente al incluir este archivo
iniciarSesionApp();
