<?php
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('admin');
require_once __DIR__ . '/../configuraciones/pedidos.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

$error = '';
$valorBusqueda = $_GET['buscar_pedido'] ?? '';
$buscarPedido = is_string($valorBusqueda) ? trim($valorBusqueda) : '';
$resumenVentas = [];
$productosMasVendidos = [];
$resenas = [];
$clientesAdmin = [];
$pedidosCancelados = [];

try {
    $productos = $conexion->query(
        'SELECT id, nombre, descripcion, categoria, imagen, precio, disponible FROM productos ORDER BY nombre'
    )->fetchAll(PDO::FETCH_ASSOC);
    $clientesAdmin = $conexion->query(
        "SELECT u.id, u.nombre, u.email,
                COUNT(p.id) AS total_pedidos,
                COALESCE(SUM(CASE WHEN p.estado = 'cancelado' THEN 1 ELSE 0 END), 0) AS pedidos_cancelados,
                MAX(p.fecha) AS ultimo_pedido
         FROM usuarios u
         LEFT JOIN pedidos p ON p.usuario_id = u.id
         WHERE u.rol = 'cliente'
         GROUP BY u.id, u.nombre, u.email
         ORDER BY MAX(p.fecha) DESC, u.id DESC
         LIMIT 100"
    )->fetchAll(PDO::FETCH_ASSOC);
    $resumenVentas = $conexion->query(
        "SELECT
            (SELECT COUNT(*) FROM pedidos WHERE estado IN ('pendiente', 'confirmado', 'preparando')) AS pedidos_pendientes,
            (SELECT COUNT(*) FROM pedidos
             WHERE fecha >= CURDATE() AND fecha < DATE_ADD(CURDATE(), INTERVAL 1 DAY)) AS pedidos_hoy,
            (SELECT COALESCE(SUM(total), 0) FROM pedidos
             WHERE estado = 'entregado' AND estado_pago = 'pagado'
               AND fecha >= CURDATE() AND fecha < DATE_ADD(CURDATE(), INTERVAL 1 DAY)) AS ventas_hoy,
            (SELECT COUNT(*) FROM productos WHERE disponible = 1) AS productos_disponibles,
            (SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente') AS clientes_registrados,
            (SELECT COUNT(DISTINCT usuario_id) FROM pedidos) AS clientes_con_pedido,
            (SELECT COUNT(*) FROM pedidos WHERE estado = 'cancelado') AS pedidos_cancelados,
            (SELECT COUNT(DISTINCT pedido_id) FROM historial_pedido
             WHERE estado = 'cancelado'
               AND fecha_cambio >= CURDATE()
               AND fecha_cambio < DATE_ADD(CURDATE(), INTERVAL 1 DAY)) AS cancelaciones_hoy"
    )->fetch(PDO::FETCH_ASSOC);
    $pedidosCancelados = $conexion->query(
        "SELECT p.id, p.total, p.telefono_contacto, u.nombre, u.email,
                ultima_cancelacion.fecha_cambio AS fecha_cancelacion,
                CASE WHEN ultima_cancelacion.usuario_id IS NULL THEN NULL
                     ELSE CONCAT(COALESCE(usuario_cancelador.nombre, 'Usuario eliminado'),
                                 ' (', COALESCE(usuario_cancelador.rol, 'sin usuario'), ')')
                END AS cancelado_por
         FROM pedidos p
         JOIN usuarios u ON u.id = p.usuario_id
         LEFT JOIN (
             SELECT historial.pedido_id, historial.usuario_id, historial.fecha_cambio
             FROM historial_pedido historial
             JOIN (
                 SELECT pedido_id, MAX(id) AS ultimo_id
                 FROM historial_pedido
                 WHERE estado = 'cancelado'
                 GROUP BY pedido_id
             ) ultimo ON ultimo.ultimo_id = historial.id
             WHERE historial.estado = 'cancelado'
         ) ultima_cancelacion ON ultima_cancelacion.pedido_id = p.id
         LEFT JOIN usuarios usuario_cancelador ON usuario_cancelador.id = ultima_cancelacion.usuario_id
         WHERE p.estado = 'cancelado'
         ORDER BY COALESCE(ultima_cancelacion.fecha_cambio, p.fecha) DESC, p.id DESC
         LIMIT 100"
    )->fetchAll(PDO::FETCH_ASSOC);
    $productosMasVendidos = $conexion->query(
        "SELECT pr.nombre, SUM(dp.cantidad) AS unidades_vendidas
         FROM detalle_pedido dp
         JOIN pedidos p ON p.id = dp.pedido_id
         JOIN productos pr ON pr.id = dp.producto_id
         WHERE p.estado = 'entregado' AND p.estado_pago = 'pagado'
         GROUP BY pr.id, pr.nombre
         ORDER BY unidades_vendidas DESC, pr.nombre
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
    $resenas = $conexion->query(
        "SELECT r.id, r.pedido_id, r.calificacion, r.comentario, r.estado,
                r.fecha_creacion, u.nombre AS cliente_nombre
         FROM resenas r
         JOIN usuarios u ON u.id = r.usuario_id
         ORDER BY CASE WHEN r.estado = 'pendiente' THEN 0 ELSE 1 END,
                  r.fecha_creacion DESC
         LIMIT 100"
    )->fetchAll(PDO::FETCH_ASSOC);

    $consultaPedidosSql =
        'SELECT p.id, p.fecha, p.estado, p.estado_pago, p.total, p.telefono_contacto,
                p.tipo_entrega, p.direccion_entrega, p.metodo_pago, p.costo_domicilio,
                u.nombre, u.email
         FROM pedidos p
         JOIN usuarios u ON u.id = p.usuario_id';
    $parametrosPedidos = [];
    if ($buscarPedido !== '') {
        $consultaPedidosSql .=
            ' WHERE CAST(p.id AS CHAR) LIKE :pedido_id
                OR u.nombre LIKE :cliente_nombre
                OR u.email LIKE :cliente_email';
        $terminoBusqueda = '%' . $buscarPedido . '%';
        $parametrosPedidos = [
            'pedido_id' => $terminoBusqueda,
            'cliente_nombre' => $terminoBusqueda,
            'cliente_email' => $terminoBusqueda,
        ];
    }
    $consultaPedidosSql .= ' ORDER BY p.fecha DESC, p.id DESC LIMIT 100';
    $consultaPedidos = $conexion->prepare($consultaPedidosSql);
    $consultaPedidos->execute($parametrosPedidos);
    $pedidos = $consultaPedidos->fetchAll(PDO::FETCH_ASSOC);

    if ($pedidos) {
        $indicesPedidos = [];
        $idsPedidos = [];
        foreach ($pedidos as $indice => &$pedido) {
            $pedido['detalles'] = [];
            $id = (int) $pedido['id'];
            $indicesPedidos[$id] = $indice;
            $idsPedidos[] = $id;
        }
        unset($pedido);

        $marcadores = implode(',', array_fill(0, count($idsPedidos), '?'));
        $consultaDetalles = $conexion->prepare(
            "SELECT dp.pedido_id, dp.cantidad, dp.precio_unitario, pr.nombre AS producto_nombre
             FROM detalle_pedido dp
             JOIN productos pr ON pr.id = dp.producto_id
             WHERE dp.pedido_id IN ($marcadores)
             ORDER BY pr.nombre"
        );
        $consultaDetalles->execute($idsPedidos);
        foreach ($consultaDetalles->fetchAll(PDO::FETCH_ASSOC) as $detalle) {
            $indice = $indicesPedidos[(int) $detalle['pedido_id']];
            $pedidos[$indice]['detalles'][] = $detalle;
        }
    }
} catch (PDOException $e) {
    error_log('Error al cargar panel admin: ' . $e->getMessage());
    $error = 'No se pudieron cargar los datos del panel. Revisa la base de datos.';
    $productos = [];
    $clientesAdmin = [];
    $pedidosCancelados = [];
    $pedidos = [];
    $resumenVentas = [];
    $productosMasVendidos = [];
    $resenas = [];
}

$mensajes = [
    'producto' => 'Producto guardado.',
    'producto_actualizado' => 'Los datos del producto se actualizaron.',
    'imagen_actualizada' => 'La imagen del producto se actualizó.',
    'imagen_error' => 'No se pudo guardar la imagen. Usa JPG, PNG o WEBP de máximo 3 MB y verifica que todos los campos estén correctos.',
    'estado' => 'Estado del pedido actualizado.',
    'pago' => 'Estado del pago actualizado.',
    'resena' => 'La visibilidad de la reseña fue actualizada.',
    'disponibilidad' => 'Disponibilidad actualizada.',
    'error' => 'No se pudo completar la acción. Revisa los datos e inténtalo de nuevo.',
    'sesion' => 'La sesión expiró. Intenta nuevamente.',
];
$mensaje = $mensajes[$_GET['resultado'] ?? ''] ?? '';
$esc = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - San Pernil PRS</title>
    <style>
        body { font-family: 'DM Sans', 'Segoe UI', sans-serif; margin: 0; background: #fbf9f4; color: #23211e; }
        header { background: #fbf9f4; color: #23211e; padding: 16px 5%; display: flex; justify-content: space-between; align-items: center; }
        header a, button { background: #b83a24; color: white; border: 0; border-radius: 4px; padding: 9px 13px; text-decoration: none; cursor: pointer; }
        main { max-width: 1150px; margin: 28px auto; padding: 0 18px; }
        section { background: #fffdf9; border: 1px solid #e5dfd5; border-radius: 8px; padding: 20px; margin: 20px 0; box-shadow: 0 8px 24px rgba(38, 51, 34, 0.07); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
        input, textarea, select { box-sizing: border-box; padding: 9px; border: 1px solid #d8cbb9; border-radius: 4px; width: 100%; }
        form.producto { display: grid; grid-template-columns: 1fr 1.5fr 140px 1.2fr auto; gap: 10px; align-items: center; }
        .tabla { overflow-x: auto; } table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .nav-secciones { display: flex; flex-wrap: wrap; gap: 10px; margin: 18px 0; }
        .nav-secciones a { color: #263322; text-decoration: none; font-weight: 600; background: #f4efe6; border-radius: 4px; padding: 9px 12px; }
        th, td { text-align: left; border-bottom: 1px solid #e5dfd5; padding: 10px 8px; vertical-align: top; }
        th { background: #f4efe6; } .aviso { padding: 12px; border-radius: 4px; background: #edf2e8; color: #354630; }
        .error { background: #fff0eb; color: #8d2f1e; } .inline { display: flex; gap: 8px; min-width: 210px; }
        .resumen-admin { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
        .metrica-admin { padding: 16px; border: 1px solid #e5dfd5; border-radius: 6px; background: #f4efe6; }
        .metrica-admin strong { display: block; color: #b83a24; font-size: 1.4rem; margin-top: 6px; }
        .moderacion-resena { display: flex; flex-wrap: wrap; gap: 6px; min-width: 170px; }
        .moderacion-resena button { white-space: nowrap; }
        .miniatura { width: 90px; height: 68px; object-fit: cover; border-radius: 6px; display: block; margin-bottom: 8px; }
        .sin-imagen { display: grid; place-items: center; width: 90px; height: 68px; margin-bottom: 8px; border-radius: 4px; background: #f4efe6; color: #6c665e; font-size: 12px; text-align: center; }
        form.producto-editar { display: grid; grid-template-columns: minmax(150px, 1fr) minmax(180px, 1.3fr) 125px auto; gap: 8px; align-items: end; min-width: 700px; }
        form.producto-editar label { font-size: 13px; }
        @media (max-width: 650px) {
            form.producto, form.producto-editar { grid-template-columns: 1fr; min-width: 0; }
            header { padding: 14px; }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <style>
        body.admin-page {
            min-height: 100vh;
            background: #f4efe6;
        }

        .admin-header {
            position: sticky;
            top: 0;
            z-index: 30;
            min-height: 66px;
            padding: 10px max(4%, calc((100% - 1440px) / 2));
            color: #fffaf0 !important;
            background: #263322 !important;
            border: 0 !important;
            box-shadow: 0 8px 26px rgba(25, 34, 22, 0.18) !important;
        }

        .admin-brand,
        .admin-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-brand {
            color: #fffaf0 !important;
            text-decoration: none;
        }

        .admin-logo {
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            border: 1px solid rgba(255, 250, 240, 0.35);
            border-radius: 50%;
            color: #fffaf0;
            background: #b83a24;
            font-weight: 800;
        }

        .admin-brand-text {
            display: grid;
            gap: 2px;
        }

        .admin-brand-text small {
            color: rgba(255, 250, 240, 0.72);
            font-size: 0.76rem;
        }

        .admin-user-name {
            color: rgba(255, 250, 240, 0.82);
            font-size: 0.9rem;
        }

        .admin-header a.cerrar-admin {
            border: 1px solid rgba(255, 250, 240, 0.32);
            border-radius: 999px;
            color: #fffaf0 !important;
            background: transparent !important;
        }

        .admin-header a.cerrar-admin:hover {
            background: rgba(255, 255, 255, 0.12) !important;
        }

        .admin-layout {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            gap: 26px;
            width: min(1440px, calc(100% - 40px));
            margin: 28px auto 56px;
        }

        .admin-sidebar {
            position: sticky;
            top: 96px;
            align-self: start;
            padding: 18px 12px;
            border: 1px solid #e5dfd5;
            border-radius: 12px;
            background: #fffdf9;
            box-shadow: 0 10px 28px rgba(38, 51, 34, 0.08);
        }

        .admin-sidebar-title {
            margin: 0 10px 10px;
            color: #8d8171;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.14em;
        }

        .admin-sidebar .nav-secciones {
            display: grid;
            gap: 4px;
            margin: 0;
        }

        .admin-sidebar .nav-secciones a {
            padding: 11px 12px;
            border-radius: 7px;
            color: #4b5143 !important;
            background: transparent !important;
            text-decoration: none;
        }

        .admin-sidebar .nav-secciones a:hover,
        .admin-sidebar .nav-secciones a:focus-visible {
            color: #9c2e1b !important;
            background: #f7eee8 !important;
            outline-color: #d49a3a;
        }

        main.admin-contenido {
            width: 100%;
            max-width: none;
            min-width: 0;
            margin: 0;
            padding: 0;
        }

        .admin-page-heading {
            margin: 4px 0 22px;
        }

        .admin-page-heading p {
            margin: 0 0 7px;
            color: #8d8171;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }

        .admin-page-heading h1 {
            margin: 0 0 8px;
            font-size: clamp(2rem, 4vw, 2.8rem);
        }

        .admin-page-heading .admin-subtitle {
            color: #6c665e;
            font-size: 1rem;
            font-weight: 400;
            letter-spacing: normal;
            line-height: 1.5;
            text-transform: none;
        }

        .admin-contenido section {
            scroll-margin-top: 96px;
            border-radius: 12px;
        }

        .admin-contenido section h2 {
            margin-top: 0;
        }

        .metrica-admin {
            min-height: 86px;
            padding: 18px;
            border-radius: 9px;
            background: #f8f4ec;
        }

        .metrica-admin strong {
            color: #263322;
            font-size: 1.55rem;
        }

        .metrica-admin.alerta-metrica {
            border-color: rgba(184, 58, 36, 0.22);
            background: #fff2ec;
        }

        .metrica-admin.alerta-metrica strong {
            color: #b83a24;
        }

        .nota-admin {
            color: #6c665e;
            line-height: 1.55;
        }

        .admin-contenido .tabla {
            border-radius: 8px;
        }

        .admin-contenido table {
            min-width: 720px;
        }

        .admin-contenido th {
            color: #263322;
            white-space: nowrap;
        }

        .admin-contenido td small {
            color: #6c665e;
        }

        @media (max-width: 950px) {
            .admin-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
                margin-top: 18px;
            }

            .admin-sidebar {
                position: static;
                padding: 12px;
            }

            .admin-sidebar .nav-secciones {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 4px;
            }

            .admin-sidebar .nav-secciones a {
                flex: 0 0 auto;
                white-space: nowrap;
            }
        }

        @media (max-width: 600px) {
            .admin-header {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
                padding: 12px 16px;
            }

            .admin-user {
                width: 100%;
                justify-content: space-between;
            }

            .admin-layout {
                width: calc(100% - 24px);
                margin-top: 14px;
            }

            .admin-sidebar {
                top: 0;
            }

            .admin-contenido section {
                padding: 16px;
            }

            .inline {
                flex-wrap: wrap;
                min-width: 0;
            }
        }
    </style>
</head>
<body class="admin-page">
<header class="admin-header">
    <a class="admin-brand" href="admin.php">
        <span class="admin-logo" aria-hidden="true">SP</span>
        <span class="admin-brand-text"><strong>San Pernil PRS</strong><small>Panel de administración</small></span>
    </a>
    <div class="admin-user">
        <span class="admin-user-name"><?php echo $esc(trim($_SESSION['usuario_nombre'] ?? '') ?: 'Administrador'); ?></span>
        <a class="cerrar-admin" href="logout.php">Cerrar sesión</a>
    </div>
</header>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <p class="admin-sidebar-title">GESTIÓN DEL LOCAL</p>
        <nav class="nav-secciones" aria-label="Secciones del panel">
            <a href="#resumen">Resumen</a>
            <a href="#pedidos">Pedidos</a>
            <a href="#cancelaciones">Cancelaciones</a>
            <a href="#clientes">Clientes y registros</a>
            <a href="#menu">Menú y fotos</a>
            <a href="#resenas">Reseñas</a>
        </nav>
    </aside>
    <main class="admin-contenido">
        <div class="admin-page-heading">
            <p>GESTIÓN DEL LOCAL</p>
            <h1>Panel de administración</h1>
            <p class="admin-subtitle">Consulta pedidos, clientes, cancelaciones y el estado de tu menú.</p>
        </div>
    <?php if ($error !== ''): ?><p class="aviso error"><?php echo $esc($error); ?></p><?php endif; ?>
    <?php if ($mensaje !== ''): ?><p class="aviso"><?php echo $esc($mensaje); ?></p><?php endif; ?>

    <section id="resumen">
        <h2>Resumen de hoy</h2>
        <div class="resumen-admin">
            <div class="metrica-admin">Pedidos pendientes o en curso<strong><?php echo (int) ($resumenVentas['pedidos_pendientes'] ?? 0); ?></strong></div>
            <div class="metrica-admin">Pedidos recibidos hoy<strong><?php echo (int) ($resumenVentas['pedidos_hoy'] ?? 0); ?></strong></div>
            <div class="metrica-admin">Ventas cobradas hoy<strong>COP $<?php echo number_format((float) ($resumenVentas['ventas_hoy'] ?? 0), 0, ',', '.'); ?></strong></div>
            <div class="metrica-admin">Clientes registrados<strong><?php echo (int) ($resumenVentas['clientes_registrados'] ?? 0); ?></strong></div>
            <div class="metrica-admin">Clientes que han pedido<strong><?php echo (int) ($resumenVentas['clientes_con_pedido'] ?? 0); ?></strong></div>
            <div class="metrica-admin alerta-metrica">Pedidos cancelados<strong><?php echo (int) ($resumenVentas['pedidos_cancelados'] ?? 0); ?></strong></div>
            <div class="metrica-admin alerta-metrica">Cancelaciones de hoy<strong><?php echo (int) ($resumenVentas['cancelaciones_hoy'] ?? 0); ?></strong></div>
            <div class="metrica-admin">Productos disponibles<strong><?php echo (int) ($resumenVentas['productos_disponibles'] ?? 0); ?></strong></div>
        </div>
        <h3>Productos más vendidos (pedidos pagados y entregados)</h3>
        <?php if ($productosMasVendidos): ?>
            <ol>
                <?php foreach ($productosMasVendidos as $productoVendido): ?>
                    <li><?php echo $esc($productoVendido['nombre']); ?> — <?php echo (int) $productoVendido['unidades_vendidas']; ?> unidades</li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <p>Aún no hay ventas pagadas y entregadas para mostrar.</p>
        <?php endif; ?>
    </section>

    <section id="menu">
        <h2>Agregar producto al menú</h2>
        <form class="producto" action="../controladores/admin_accion.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
            <input type="hidden" name="accion" value="crear_producto">
            <label>Nombre<input name="nombre" maxlength="150" required></label>
            <label>Descripción<textarea name="descripcion" maxlength="1000" rows="2"></textarea></label>
            <label>Categoría
                <select name="categoria" required>
                    <option value="comida">Comida</option>
                    <option value="bebida">Bebida</option>
                </select>
            </label>
            <label>Precio (COP)<input name="precio" type="number" min="1" max="99999999" step="1" required></label>
            <label>Foto (JPG, PNG o WEBP)<input name="imagen" type="file" accept="image/jpeg,image/png,image/webp" required></label>
            <button type="submit">Guardar</button>
        </form>
        <h3>Menú (<?php echo count($productos); ?>)</h3>
        <div class="tabla"><table>
            <thead><tr><th>Foto</th><th>Editar producto</th><th>Disponible</th></tr></thead>
            <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td>
                        <?php if (!empty($producto['imagen'])): ?>
                            <img class="miniatura" src="../<?php echo $esc($producto['imagen']); ?>" alt="<?php echo $esc($producto['nombre']); ?>">
                        <?php else: ?>
                            <span class="sin-imagen">Sin imagen</span>
                        <?php endif; ?>
                        <form action="../controladores/admin_accion.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="actualizar_imagen">
                            <input type="hidden" name="producto_id" value="<?php echo (int) $producto['id']; ?>">
                            <input name="imagen" type="file" accept="image/jpeg,image/png,image/webp" required>
                            <button type="submit">Subir foto</button>
                        </form>
                    </td>
                    <td>
                        <form class="producto-editar" action="../controladores/admin_accion.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="actualizar_producto">
                            <input type="hidden" name="producto_id" value="<?php echo (int) $producto['id']; ?>">
                            <label>Nombre
                                <input name="nombre" maxlength="150" value="<?php echo $esc($producto['nombre']); ?>" required>
                            </label>
                            <label>Descripción
                                <textarea name="descripcion" maxlength="1000" rows="2"><?php echo $esc($producto['descripcion']); ?></textarea>
                            </label>
                            <label>Categoría
                                <select name="categoria" required>
                                    <option value="comida" <?php echo ($producto['categoria'] ?? 'comida') === 'comida' ? 'selected' : ''; ?>>Comida</option>
                                    <option value="bebida" <?php echo ($producto['categoria'] ?? 'comida') === 'bebida' ? 'selected' : ''; ?>>Bebida</option>
                                </select>
                            </label>
                            <label>Precio (COP)
                                <input name="precio" type="number" min="1" max="99999999" step="1" value="<?php echo (int) $producto['precio']; ?>" required>
                            </label>
                            <button type="submit">Guardar cambios</button>
                        </form>
                    </td>
                    <td>
                        <form action="../controladores/admin_accion.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="alternar_producto">
                            <input type="hidden" name="producto_id" value="<?php echo (int) $producto['id']; ?>">
                            <input type="hidden" name="disponible" value="<?php echo $producto['disponible'] ? '0' : '1'; ?>">
                            <button type="submit"><?php echo $producto['disponible'] ? 'Desactivar' : 'Activar'; ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$productos): ?><tr><td colspan="3">Aún no hay productos. Agrega el primero arriba.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>

    <section id="pedidos">
        <h2>Pedidos (<?php echo count($pedidos); ?><?php echo $buscarPedido === '' ? ' más recientes' : ' encontrados'; ?>)</h2>
        <p>Confirma el pago solo después de verificar el efectivo recibido o la transferencia por Nequi.</p>
        <form method="GET" action="admin.php#pedidos">
            <label for="buscar_pedido">Buscar por número de pedido, cliente o correo</label>
            <div class="inline">
                <input id="buscar_pedido" name="buscar_pedido" value="<?php echo $esc($buscarPedido); ?>" maxlength="100">
                <button type="submit">Buscar</button>
                <?php if ($buscarPedido !== ''): ?><a href="admin.php#pedidos">Limpiar</a><?php endif; ?>
            </div>
        </form>
        <div class="tabla"><table>
            <thead><tr><th>Número</th><th>Cliente</th><th>Detalle del pedido</th><th>Entrega y pago</th><th>Fecha</th><th>Total</th><th>Estado</th><th>Estado del pago</th></tr></thead>
            <tbody>
            <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td>#<?php echo (int) $pedido['id']; ?></td>
                    <td><?php echo $esc($pedido['nombre'] . ' (' . $pedido['email'] . ')'); ?></td>
                    <td>
                        <ul>
                            <?php foreach ($pedido['detalles'] as $detalle): ?>
                                <li>
                                    <?php echo (int) $detalle['cantidad']; ?> × <?php echo $esc($detalle['producto_nombre']); ?>
                                    — COP $<?php echo number_format((float) $detalle['precio_unitario'] * (int) $detalle['cantidad'], 0, ',', '.'); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                    <td>
                        <?php echo $esc(TIPOS_ENTREGA_PEDIDO[$pedido['tipo_entrega']] ?? 'Sin especificar'); ?>
                        <br>Teléfono: <?php echo $esc($pedido['telefono_contacto'] ?: 'No registrado'); ?>
                        <?php if ($pedido['tipo_entrega'] === 'domicilio' && !empty($pedido['direccion_entrega'])): ?>
                            <br>Dirección: <?php echo $esc($pedido['direccion_entrega']); ?>
                        <?php endif; ?>
                        <br>Pago: <?php echo $esc(METODOS_PAGO_PEDIDO[$pedido['metodo_pago']] ?? 'Sin especificar'); ?>
                        <br>Estado del pago: <?php echo $esc(ESTADOS_PAGO_PEDIDO[$pedido['estado_pago']] ?? 'Pendiente'); ?>
                        <?php if ((float) $pedido['costo_domicilio'] > 0): ?>
                            <br>Domicilio: COP $<?php echo number_format((float) $pedido['costo_domicilio'], 0, ',', '.'); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $esc($pedido['fecha']); ?></td>
                    <td>COP $<?php echo number_format((float) $pedido['total'], 0, ',', '.'); ?></td>
                    <td>
                        <form class="inline" action="../controladores/admin_accion.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="actualizar_pedido">
                            <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido['id']; ?>">
                            <select name="estado">
                                <?php foreach (['pendiente', 'confirmado', 'preparando', 'entregado', 'cancelado'] as $estado): ?>
                                    <option value="<?php echo $estado; ?>" <?php echo $estado === $pedido['estado'] ? 'selected' : ''; ?>><?php echo ucfirst($estado); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Guardar</button>
                        </form>
                    </td>
                    <td>
                        <form class="inline" action="../controladores/admin_accion.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="actualizar_pago">
                            <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido['id']; ?>">
                            <select name="estado_pago" aria-label="Estado del pago del pedido <?php echo (int) $pedido['id']; ?>">
                                <?php foreach (ESTADOS_PAGO_PEDIDO as $codigoPago => $nombrePago): ?>
                                    <option value="<?php echo $esc($codigoPago); ?>" <?php echo $codigoPago === $pedido['estado_pago'] ? 'selected' : ''; ?>><?php echo $esc($nombrePago); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Guardar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$pedidos): ?><tr><td colspan="8"><?php echo $buscarPedido === '' ? 'Todavía no hay pedidos.' : 'No se encontraron pedidos con esa búsqueda.'; ?></td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>

    <section id="cancelaciones">
        <h2>Cancelaciones (<?php echo (int) ($resumenVentas['pedidos_cancelados'] ?? 0); ?> en total)</h2>
        <p class="nota-admin">Se muestran las 100 cancelaciones más recientes, quién hizo el pedido y, si quedó registrado, quién cambió su estado a cancelado.</p>
        <div class="tabla"><table>
            <thead><tr><th>Pedido</th><th>Cliente que pidió</th><th>Cancelado por</th><th>Fecha de cancelación</th><th>Teléfono</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($pedidosCancelados as $pedidoCancelado): ?>
                <tr>
                    <td>#<?php echo (int) $pedidoCancelado['id']; ?></td>
                    <td><?php echo $esc($pedidoCancelado['nombre']); ?><br><small><?php echo $esc($pedidoCancelado['email']); ?></small></td>
                    <td><?php echo $esc($pedidoCancelado['cancelado_por'] ?: 'No disponible en el historial'); ?></td>
                    <td><?php echo $esc($pedidoCancelado['fecha_cancelacion'] ?: 'No registrada en el historial'); ?></td>
                    <td><?php echo $esc($pedidoCancelado['telefono_contacto'] ?: 'No registrado'); ?></td>
                    <td>COP $<?php echo number_format((float) $pedidoCancelado['total'], 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$pedidosCancelados): ?><tr><td colspan="6">Todavía no hay pedidos cancelados.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>

    <section id="resenas">
        <h2>Reseñas (máximo 100)</h2>
        <div class="tabla"><table>
            <thead><tr><th>Pedido</th><th>Cliente</th><th>Calificación</th><th>Comentario</th><th>Estado y moderación</th></tr></thead>
            <tbody>
            <?php foreach ($resenas as $resena): ?>
                <tr>
                    <td>#<?php echo (int) $resena['pedido_id']; ?></td>
                    <td><?php echo $esc($resena['cliente_nombre']); ?><br><small><?php echo $esc($resena['fecha_creacion']); ?></small></td>
                    <td><?php echo (int) $resena['calificacion']; ?>/5</td>
                    <td><?php echo $esc($resena['comentario'] !== '' ? $resena['comentario'] : 'Sin comentario'); ?></td>
                    <td>
                        <?php echo $esc(ucfirst($resena['estado'])); ?>
                        <form class="moderacion-resena" action="../controladores/admin_accion.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                            <input type="hidden" name="accion" value="moderar_resena">
                            <input type="hidden" name="resena_id" value="<?php echo (int) $resena['id']; ?>">
                            <?php if ($resena['estado'] !== 'aprobada'): ?>
                                <button type="submit" name="estado_resena" value="aprobada">Aprobar</button>
                            <?php endif; ?>
                            <?php if ($resena['estado'] !== 'rechazada'): ?>
                                <button type="submit" name="estado_resena" value="rechazada">Rechazar</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$resenas): ?><tr><td colspan="5">Todavía no hay reseñas.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>

    <section id="clientes">
        <h2>Clientes y registros (máximo 100)</h2>
        <p class="nota-admin">Consulta quiénes se registraron, cuántos pedidos han hecho y cuántos han cancelado.</p>
        <div class="tabla"><table>
            <thead><tr><th>Cliente</th><th>Correo</th><th>Pedidos</th><th>Cancelados</th><th>Último pedido</th></tr></thead>
            <tbody>
            <?php foreach ($clientesAdmin as $clienteAdmin): ?>
                <tr>
                    <td><?php echo $esc(trim($clienteAdmin['nombre']) ?: 'Sin nombre registrado'); ?></td>
                    <td><?php echo $esc($clienteAdmin['email']); ?></td>
                    <td><?php echo (int) $clienteAdmin['total_pedidos']; ?></td>
                    <td><?php echo (int) $clienteAdmin['pedidos_cancelados']; ?></td>
                    <td><?php echo $esc($clienteAdmin['ultimo_pedido'] ?: 'Sin pedidos'); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$clientesAdmin): ?><tr><td colspan="5">Aún no hay clientes registrados.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
</main>
</div>
</body>
</html>
