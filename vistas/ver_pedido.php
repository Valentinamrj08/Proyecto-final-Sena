<?php
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('cliente');
require_once __DIR__ . '/../configuraciones/pedidos.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

$esc = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$pedidoId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$pedido = null;
$detalles = [];
$errorCarga = '';

if ($pedidoId === false || $pedidoId < 1) {
    http_response_code(404);
    $errorCarga = 'No encontramos ese pedido en tu cuenta.';
} else {
    try {
        $consultaPedido = $conexion->prepare(
            'SELECT id, fecha, estado, total, telefono_contacto, tipo_entrega,
                    direccion_entrega, metodo_pago, estado_pago, costo_domicilio
             FROM pedidos
             WHERE id = :id AND usuario_id = :usuario_id
             LIMIT 1'
        );
        $consultaPedido->execute([
            'id' => $pedidoId,
            'usuario_id' => $_SESSION['usuario_id'],
        ]);
        $pedido = $consultaPedido->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            http_response_code(404);
            $errorCarga = 'No encontramos ese pedido en tu cuenta.';
        } else {
            $consultaDetalles = $conexion->prepare(
                'SELECT dp.cantidad, dp.precio_unitario, pr.nombre AS producto_nombre
                 FROM detalle_pedido dp
                 JOIN productos pr ON pr.id = dp.producto_id
                 WHERE dp.pedido_id = :pedido_id
                 ORDER BY pr.nombre'
            );
            $consultaDetalles->execute(['pedido_id' => $pedidoId]);
            $detalles = $consultaDetalles->fetchAll(PDO::FETCH_ASSOC);

            $consultaHistorial = $conexion->prepare(
                'SELECT h.estado, h.fecha_cambio, u.nombre AS usuario_nombre
                 FROM historial_pedido h
                 LEFT JOIN usuarios u ON u.id = h.usuario_id
                 WHERE h.pedido_id = :pedido_id
                 ORDER BY h.fecha_cambio, h.id'
            );
            $consultaHistorial->execute(['pedido_id' => $pedidoId]);
            $historial = $consultaHistorial->fetchAll(PDO::FETCH_ASSOC);

            $consultaResena = $conexion->prepare(
                'SELECT id, calificacion, comentario, estado, fecha_creacion
                 FROM resenas
                 WHERE pedido_id = :pedido_id AND usuario_id = :usuario_id
                 LIMIT 1'
            );
            $consultaResena->execute([
                'pedido_id' => $pedidoId,
                'usuario_id' => $_SESSION['usuario_id'],
            ]);
            $resena = $consultaResena->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    } catch (PDOException $e) {
        error_log('Error al consultar el detalle del pedido: ' . $e->getMessage());
        $pedido = null;
        $detalles = [];
        $historial = [];
        $resena = null;
        $errorCarga = 'No se pudo cargar el detalle del pedido. Intenta nuevamente más tarde.';
    }
}

$estados = [
    'pendiente' => 'Pendiente',
    'confirmado' => 'Confirmado',
    'preparando' => 'En preparación',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];
$mensajesResena = [
    'resena_enviada' => 'Gracias. Tu reseña quedó pendiente de aprobación.',
    'resena_existente' => 'Ya enviaste una reseña para este pedido.',
    'resena_no_entregado' => 'Puedes dejar una reseña cuando el pedido figure como entregado.',
    'resena_datos' => 'La calificación debe estar entre 1 y 5 y el comentario no puede superar 1000 caracteres.',
    'resena_error' => 'No se pudo guardar la reseña. Intenta nuevamente.',
    'sesion' => 'La sesión expiró. Intenta nuevamente.',
];
$mensajeResena = $mensajesResena[$_GET['resultado'] ?? ''] ?? '';
$mapaLocal = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(UBICACION_LOCAL_MAPA);
$mapaEntrega = $pedido && $pedido['tipo_entrega'] === 'domicilio' && !empty($pedido['direccion_entrega'])
    ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($pedido['direccion_entrega'])
    : '';
$rutaEntrega = $mapaEntrega !== ''
    ? 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode(UBICACION_LOCAL_MAPA)
        . '&destination=' . rawurlencode($pedido['direccion_entrega']) . '&travelmode=driving'
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del pedido - Lechonería San Pernil PRS</title>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <link rel="stylesheet" href="../assets/css/cliente-pedidos.css">
</head>
<body>
<?php require __DIR__ . '/parciales/navegacion-cliente.php'; ?>
<main class="pagina-cliente">
    <?php if ($errorCarga !== ''): ?>
        <section class="tarjeta-cliente">
            <h1>Tu pedido en detalle</h1>
            <p class="alerta-cliente alerta-error"><?php echo $esc($errorCarga); ?></p>
            <a class="boton-cliente" href="mis_pedidos.php">Volver a mis pedidos</a>
        </section>
    <?php else: ?>
        <section class="tarjeta-cliente">
            <p><a href="mis_pedidos.php">← Volver a mis pedidos</a></p>
            <div class="pedido-cabecera">
                <h1>Pedido #<?php echo (int) $pedido['id']; ?></h1>
                <span class="estado-pedido"><?php echo $esc($estados[$pedido['estado']] ?? ucfirst($pedido['estado'])); ?></span>
            </div>
            <p><strong>Fecha:</strong> <?php echo $esc($pedido['fecha']); ?></p>

            <?php if ($pedido['estado'] === 'cancelado'): ?>
                <p class="alerta-cliente alerta-error">Este pedido fue cancelado.</p>
            <?php endif; ?>
            <h2>Estado del pedido</h2>
            <?php if ($historial): ?>
                <ol class="historial-pedido">
                    <?php foreach ($historial as $evento): ?>
                        <li>
                            <strong><?php echo $esc($estados[$evento['estado']] ?? ucfirst($evento['estado'])); ?></strong>
                            <time datetime="<?php echo $esc(date(DATE_ATOM, strtotime($evento['fecha_cambio']))); ?>"><?php echo $esc($evento['fecha_cambio']); ?></time>
                            <?php if (!empty($evento['usuario_nombre'])): ?>
                                <span>Actualizado por <?php echo $esc($evento['usuario_nombre']); ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p>Estado actual: <strong><?php echo $esc($estados[$pedido['estado']] ?? ucfirst($pedido['estado'])); ?></strong>. No hay cambios anteriores registrados para este pedido.</p>
            <?php endif; ?>

            <h2>Lo que elegiste</h2>
            <div class="tabla-contenedor">
                <table class="tabla-pedido">
                    <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($detalles as $detalle): ?>
                        <tr>
                            <td><?php echo $esc($detalle['producto_nombre']); ?></td>
                            <td><?php echo (int) $detalle['cantidad']; ?></td>
                            <td>COP $<?php echo number_format((float) $detalle['precio_unitario'], 0, ',', '.'); ?></td>
                            <td>COP $<?php echo number_format((float) $detalle['precio_unitario'] * (int) $detalle['cantidad'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ((float) $pedido['costo_domicilio'] > 0): ?>
                        <tr><td colspan="3">Domicilio</td><td>COP $<?php echo number_format((float) $pedido['costo_domicilio'], 0, ',', '.'); ?></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="total-pedido">Total: COP $<?php echo number_format((float) $pedido['total'], 0, ',', '.'); ?></p>

            <h2>Entrega y pago</h2>
            <p><strong>Entrega:</strong> <?php echo $esc(TIPOS_ENTREGA_PEDIDO[$pedido['tipo_entrega']] ?? 'Sin especificar'); ?></p>
            <?php if ($pedido['tipo_entrega'] === 'domicilio'): ?>
                <p><strong>Dirección:</strong> <?php echo $esc($pedido['direccion_entrega'] ?: 'No registrada'); ?></p>
            <?php endif; ?>
            <p><strong>Teléfono:</strong> <?php echo $esc($pedido['telefono_contacto'] ?: 'No registrado'); ?></p>
            <p><strong>Método de pago:</strong> <?php echo $esc(METODOS_PAGO_PEDIDO[$pedido['metodo_pago']] ?? 'Sin especificar'); ?></p>
            <p><strong>Estado del pago:</strong> <?php echo $esc(ESTADOS_PAGO_PEDIDO[$pedido['estado_pago']] ?? 'Pendiente'); ?></p>

            <h2>Ubicación y mapa</h2>
            <p><?php echo $esc(UBICACION_LOCAL_REFERENCIA); ?></p>
            <div class="mapa-acciones">
                <a class="boton-cliente" href="<?php echo $esc($mapaLocal); ?>" target="_blank" rel="noopener noreferrer">Ver ubicación aproximada del local</a>
                <?php if ($mapaEntrega !== ''): ?>
                    <a class="boton-cliente" href="<?php echo $esc($mapaEntrega); ?>" target="_blank" rel="noopener noreferrer">Ver mapa del domicilio</a>
                    <a class="boton-cliente" href="<?php echo $esc($rutaEntrega); ?>" target="_blank" rel="noopener noreferrer">Ver ruta aproximada desde el local</a>
                <?php endif; ?>
            </div>
            <p class="ayuda-cliente">Los mapas se abren en Google Maps al pulsar un botón; el punto del local es solo una referencia municipal aproximada.</p>

            <h2>Cuéntanos qué te pareció</h2>
            <?php if ($mensajeResena !== ''): ?>
                <p class="alerta-cliente"><?php echo $esc($mensajeResena); ?></p>
            <?php endif; ?>
            <?php if ($resena && $resena['estado'] === 'aprobada'): ?>
                <p>Tu reseña de <?php echo (int) $resena['calificacion']; ?>/5 ya fue aprobada y está publicada.</p>
                <?php if ($resena['comentario'] !== ''): ?><blockquote><?php echo $esc($resena['comentario']); ?></blockquote><?php endif; ?>
            <?php elseif ($resena && $resena['estado'] === 'pendiente'): ?>
                <p class="alerta-cliente">Tu reseña de <?php echo (int) $resena['calificacion']; ?>/5 está pendiente de revisión.</p>
            <?php elseif ($pedido['estado'] === 'entregado'): ?>
                <?php if ($resena && $resena['estado'] === 'rechazada'): ?>
                    <p>La reseña anterior no fue aprobada. Puedes enviar una nueva para revisión.</p>
                <?php endif; ?>
                <form action="../controladores/crear_resena.php" method="POST" class="form-resena">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                    <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido['id']; ?>">
                    <label for="calificacion">Calificación
                        <select id="calificacion" name="calificacion" required>
                            <option value="">Elige una calificación</option>
                            <?php for ($nota = 5; $nota >= 1; $nota--): ?>
                                <option value="<?php echo $nota; ?>" <?php echo $resena && (int) $resena['calificacion'] === $nota ? 'selected' : ''; ?>><?php echo $nota; ?> de 5</option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label for="comentario">Comentario (opcional)
                        <textarea id="comentario" name="comentario" maxlength="1000" rows="4"><?php echo $esc($resena['comentario'] ?? ''); ?></textarea>
                    </label>
                    <button class="boton-cliente" type="submit">Enviar reseña para revisión</button>
                </form>
            <?php else: ?>
                <p>Podrás dejar una reseña cuando el pedido se marque como entregado.</p>
            <?php endif; ?>

            <?php if ($pedido['estado'] === 'pendiente'): ?>
                <form action="../controladores/cancelar_pedido.php" method="POST" onsubmit="return confirm('¿Quieres cancelar este pedido?');">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                    <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido['id']; ?>">
                    <button class="boton-peligro" type="submit">Cancelar pedido</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
