<?php
require_once __DIR__ . '/../configuraciones/auth.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/registro.php');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/registro.php?error=session');
    exit();
}

$nombre = trim($_POST['nombre'] ?? '');
$email = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');
$password = $_POST['password'] ?? '';

if ($nombre === '' || $email === '' || $password === '') {
    header('Location: ../vistas/registro.php?error=empty');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../vistas/registro.php?error=email');
    exit();
}

if (mb_strlen($nombre, 'UTF-8') > 150) {
    header('Location: ../vistas/registro.php?error=name');
    exit();
}

if (strlen($password) < 8 || strlen($password) > 72) {
    header('Location: ../vistas/registro.php?error=password');
    exit();
}

try {
    $consulta = $conexion->prepare(
        'SELECT id FROM usuarios WHERE LOWER(TRIM(email)) = :email LIMIT 1'
    );
    $consulta->execute(['email' => $email]);

    if ($consulta->fetchColumn() !== false) {
        header('Location: ../vistas/registro.php?error=exists');
        exit();
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insertar = $conexion->prepare(
        "INSERT INTO usuarios (nombre, email, password, rol)
         VALUES (:nombre, :email, :password, 'cliente')"
    );
    $insertar->execute([
        'nombre' => $nombre,
        'email' => $email,
        'password' => $hash,
    ]);

    header('Location: ../vistas/registro.php?success=1');
    exit();
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        header('Location: ../vistas/registro.php?error=exists');
        exit();
    }

    error_log('Error al registrar usuario: ' . $e->getMessage());
    header('Location: ../vistas/registro.php?error=database');
    exit();
}
