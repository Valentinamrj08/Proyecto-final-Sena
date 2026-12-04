<?php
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

$email = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: ../vistas/login.php?error=empty');
    exit();
}

try {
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

    if (password_needs_rehash($usuario['password'], PASSWORD_DEFAULT)) {
        $actualizar = $conexion->prepare('UPDATE usuarios SET password = :password WHERE id = :id');
        $actualizar->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $usuario['id'],
        ]);
    }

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
