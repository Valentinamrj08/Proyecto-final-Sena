<!DOCTYPE html>
<html lang="es">
<head>
    <?php require_once __DIR__ . '/../configuraciones/auth.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente - Lechonería San Pernil PRS</title>
    <style>
        body {
            margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #fcfbfa; color: #2b2b2b; display: flex; justify-content: center;
            align-items: center; height: 100vh;
        }
        .login-container {
            background-color: #ffffff; padding: 40px; border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); width: 100%; max-width: 400px;
            box-sizing: border-box; border-top: 5px solid #a63225;
        }
        .login-header { text-align: center; margin-bottom: 25px; }
        .login-header .logo-circle {
            width: 60px; height: 60px; background-color: #a63225; color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-weight: bold;
            font-size: 18px; margin: 0 auto 15px auto;
        }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 14px; margin-bottom: 6px; font-weight: 500; }
        .form-group input {
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;
            font-size: 14px; box-sizing: border-box;
        }
        .btn-submit {
            width: 100%; padding: 12px; background-color: #a63225; color: white; border: none;
            border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer;
        }
        .btn-submit:hover { background-color: #8c2a1e; }
        .login-footer { text-align: center; margin-top: 20px; font-size: 13px; }
        .login-footer a { color: #a63225; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo-circle">SP</div>
            <h1>Crear Cuenta</h1>
            <p>Regístrate para hacer tus pedidos</p>
        </div>

        <?php
        $mensaje = '';
        $color = '#a63225';
        $error = $_GET['error'] ?? '';

        if (isset($_GET['success'])) {
            $mensaje = 'Cuenta creada correctamente. Ya puedes iniciar sesión.';
            $color = '#246b38';
        } elseif ($error === 'empty') {
            $mensaje = 'Completa todos los campos.';
        } elseif ($error === 'email') {
            $mensaje = 'Ingresa un correo electrónico válido.';
        } elseif ($error === 'password') {
            $mensaje = 'La contraseña debe tener entre 8 y 72 caracteres.';
        } elseif ($error === 'name') {
            $mensaje = 'El nombre no puede superar los 150 caracteres.';
        } elseif ($error === 'session') {
            $mensaje = 'La sesión expiró. Vuelve a enviar el formulario.';
        } elseif ($error === 'exists') {
            $mensaje = 'Ya existe una cuenta con ese correo.';
        } elseif ($error === 'database') {
            $mensaje = 'No se pudo guardar el registro. Intenta nuevamente.';
        }
        ?>

        <?php if ($mensaje !== ''): ?>
            <p style="padding: 10px; border-radius: 6px; background: #f8f5f4; color: <?php echo $color; ?>; font-size: 14px;">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form action="../controladores/procesar_registro.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" placeholder="Ej. Juan Pérez" required>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" placeholder="Mínimo 8 caracteres" required>
            </div>

            <button type="submit" class="btn-submit">Registrarme</button>
        </form>

        <div class="login-footer">
            <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
        </div>
    </div>
</body>
</html>