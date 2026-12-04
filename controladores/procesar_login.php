<?php
/**
 * Procesa el inicio de sesión de clientes y administradores.
 * Valida método POST, token CSRF, credenciales con hash seguro y regenera la sesión.
 */
require_once __DIR__ . '/../configuraciones/auth.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/login.php');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/login.php?error=session');
    exit();
}

$emailIngresado = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
if (!is_string($emailIngresado) || !is_string($password)) {
    header('Location: ../vistas/login.php?error=empty');
    exit();
}

$email = mb_strtolower(trim($emailIngresado), 'UTF-8');

if ($email === '' || $password === '') {
    header('Location: ../vistas/login.php?error=empty');
    exit();
}

try {
    // Busca la cuenta normalizando el correo para evitar duplicados por mayúsculas o espacios
    $consulta = $conexion->prepare(
        'SELECT id, nombre, email, password, rol
         FROM usuarios
         WHERE LOWER(TRIM(email)) = :email
         LIMIT 1'
    );
    $consulta->execute(['email' => $email]);
    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$usuario || !password_verify($password, (string) $usuario['password'])) {
        header('Location: ../vistas/login.php?error=invalid');
        exit();
    }

    // Actualiza el hash automáticamente si PHP recomienda un algoritmo o costo más reciente
    if (password_needs_rehash($usuario['password'], PASSWORD_DEFAULT)) {
        $actualizar = $conexion->prepare('UPDATE usuarios SET password = :password WHERE id = :id');
        $actualizar->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $usuario['id'],
        ]);
    }

    // Regenera el ID de sesión y el token CSRF tras autenticar para prevenir fijación de sesión
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_rol'] = $usuario['rol'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header('Location: ../vistas/' . ($usuario['rol'] === 'admin' ? 'admin.php' : 'cliente.php'));
    exit();
} catch (PDOException $e) {
    error_log('Error al iniciar sesión: ' . $e->getMessage());
    header('Location: ../vistas/login.php?error=system');
    exit();
}
