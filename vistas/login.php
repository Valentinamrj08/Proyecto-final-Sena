<?php
require_once __DIR__ . '/../configuraciones/auth.php';

$error = $_GET['error'] ?? '';
$mensajes = [
    'empty' => 'Completa el correo y la contraseña.',
    'invalid' => 'Correo o contraseña incorrectos.',
    'session' => 'La sesión expiró. Intenta iniciar sesión nuevamente.',
    'system' => 'No se pudo validar el acceso. Intenta nuevamente.',
];
$mensajeError = $mensajes[$error] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Lechonería San Pernil PRS</title>
    <style>
        /* Estilos generales inspirados en tu diseño */
        body {
            margin: 0;
            padding: 24px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background:
                radial-gradient(circle at 15% 20%, rgba(245, 183, 91, 0.24), transparent 28%),
                radial-gradient(circle at 85% 80%, rgba(201, 74, 47, 0.35), transparent 30%),
                linear-gradient(135deg, #26110f 0%, #68231d 52%, #a63225 100%);
            color: #302321;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            box-sizing: border-box;
            position: relative;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            width: 220px;
            height: 220px;
            border: 1px solid rgba(255, 224, 169, 0.2);
            border-radius: 50%;
            pointer-events: none;
        }

        body::before {
            top: -90px;
            right: 8%;
            box-shadow: 0 0 0 24px rgba(255, 224, 169, 0.035), 0 0 0 50px rgba(255, 224, 169, 0.025);
        }

        body::after {
            bottom: -130px;
            left: 7%;
            width: 290px;
            height: 290px;
            box-shadow: 0 0 0 26px rgba(255, 224, 169, 0.035), 0 0 0 54px rgba(255, 224, 169, 0.025);
        }

        .login-container {
            position: relative;
            z-index: 1;
            background: rgba(255, 253, 249, 0.98);
            padding: 42px;
            border-radius: 20px;
            box-shadow: 0 24px 70px rgba(20, 7, 5, 0.38);
            width: 100%;
            max-width: 400px;
            box-sizing: border-box;
            border-top: 6px solid #e4ad55;
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header .logo-circle {
            width: 68px;
            height: 68px;
            background: linear-gradient(145deg, #c95137, #81261e);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            margin: 0 auto 17px auto;
            box-shadow: 0 8px 18px rgba(132, 38, 29, 0.25), inset 0 0 0 3px rgba(255, 255, 255, 0.2);
        }

        .login-header h1 {
            font-size: 22px;
            margin: 0;
            color: #35211d;
        }

        .login-header p {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }

        .login-header .tagline {
            color: #a63225;
            font-size: 15px;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2d8d1;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            background: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #b3402e;
            box-shadow: 0 0 0 3px rgba(179, 64, 46, 0.13);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(100deg, #a63225, #c24e34);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 7px 16px rgba(166, 50, 37, 0.2);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(166, 50, 37, 0.28);
        }

        .login-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #666;
        }

        .login-footer a {
            color: #a63225;
            font-weight: 600;
            text-decoration: none;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 32px 24px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <style>
        body.login-page {
            background-color: #1c1712;
            background-image:
                linear-gradient(90deg, rgba(18, 21, 15, 0.9), rgba(33, 22, 16, 0.72) 55%, rgba(22, 17, 14, 0.48)),
                url("../assets/menu/fondo-hero-cite.jpg");
            background-position: center, right center;
            background-size: cover, auto 100vh;
            background-repeat: no-repeat, no-repeat;
            background-attachment: fixed;
            animation: none;
            padding: 32px 5vw;
        }

        body.login-page::before,
        body.login-page::after {
            display: none;
        }

        .login-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(340px, 430px);
            align-items: center;
            gap: clamp(36px, 8vw, 110px);
            width: min(1240px, 100%);
            margin: auto;
        }

        .login-copy {
            max-width: 690px;
            color: #fffaf0;
        }

        .login-copy .login-eyebrow {
            display: inline-block;
            margin-bottom: 20px;
            color: #e7bd72;
            font-size: 0.78rem;
            font-weight: 750;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        .login-copy h2 {
            margin: 0;
            color: #fffaf0;
            font-size: clamp(3.2rem, 6.4vw, 6rem);
            font-weight: 500;
            letter-spacing: -0.045em;
            line-height: 0.98;
        }

        .login-copy h2 em {
            color: #e7bd72;
            font-weight: 500;
        }

        .login-copy p {
            max-width: 540px;
            margin: 24px 0 0;
            color: rgba(255, 250, 240, 0.84);
            font-size: 1.08rem;
            line-height: 1.7;
        }

        .login-page .login-container {
            justify-self: end;
            background: rgba(255, 253, 249, 0.94) !important;
            border: 1px solid rgba(255, 255, 255, 0.78) !important;
            border-top: 6px solid #e4ad55 !important;
            box-shadow: 0 24px 70px rgba(20, 7, 5, 0.42) !important;
        }

        .login-page .logo-circle {
            background: linear-gradient(145deg, #c95137, #81261e) !important;
            box-shadow: 0 8px 18px rgba(132, 38, 29, 0.25), inset 0 0 0 3px rgba(255, 255, 255, 0.2) !important;
        }

        .login-page .tagline {
            color: #a63225;
        }

        .login-page .btn-submit {
            background: linear-gradient(100deg, #a63225, #c24e34) !important;
            box-shadow: 0 7px 16px rgba(166, 50, 37, 0.2) !important;
        }

        .login-page .btn-submit:hover {
            background: linear-gradient(100deg, #922c21, #b3442d) !important;
        }

        @media (max-width: 760px) {
            body.login-page {
                align-items: flex-start;
                background-position: center, right top;
                background-size: cover, auto 52vh;
                background-attachment: scroll;
                padding: 28px 18px;
            }

            .login-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 26px;
                margin: auto;
            }

            .login-copy {
                max-width: 540px;
            }

            .login-copy .login-eyebrow {
                margin-bottom: 12px;
            }

            .login-copy h2 {
                font-size: clamp(2.8rem, 11vw, 4.5rem);
            }

            .login-copy p {
                margin-top: 14px;
                font-size: 1rem;
            }

            .login-page .login-container {
                justify-self: stretch;
                max-width: 540px;
                margin: 0 auto;
                padding: 30px 24px;
            }
        }
    </style>
</head>
<body class="login-page">
    <main class="login-layout">
        <div class="login-copy">
            <span class="login-eyebrow">Lechonería San Pernil PRS</span>
            <h2>El sabor de Cite,<br>hecho <em>tradición.</em></h2>
            <p>Ingresa para elegir tus preparaciones favoritas y consultar tus pedidos.</p>
        </div>

        <div class="login-container">
            <div class="login-header">
                <div class="logo-circle">SP</div>
                <h1>Iniciar sesión</h1>
                <p class="tagline">Accede a tu panel de pedidos</p>
            </div>

            <?php if ($mensajeError !== ''): ?>
                <p style="padding: 10px; border-radius: 6px; background: #fdecea; color: #8c2a1e; font-size: 14px;">
                    <?php echo htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>

            <form action="../controladores/procesar_login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn-submit">Iniciar sesión</button>
            </form>

            <div class="login-footer">
                <p>¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
            </div>
        </div>
    </main>

</body>
</html>
