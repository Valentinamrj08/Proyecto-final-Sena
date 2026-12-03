<?php
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('cliente');
require_once __DIR__ . '/../configuraciones/pedidos.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

$esc = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$errorCarga = '';
try {
    $consulta = $conexion->prepare(
        'SELECT id, fecha, estado, total, tipo_entrega, direccion_entrega, metodo_pago, estado_pago
         FROM pedidos
         WHERE usuario_id = :usuario_id
         ORDER BY fecha DESC, id DESC
         LIMIT 50'
    );
    $consulta->execute(['usuario_id' => $_SESSION['usuario_id']]);
    $pedidos = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error al cargar pedidos del cliente: ' . $e->getMessage());
    $pedidos = [];
    $errorCarga = 'No se pudieron cargar tus pedidos. Intenta nuevamente más tarde.';
}

$mensajes = [
    'creado' => 'Tu pedido fue registrado. Abre “Ver pedido” para consultar el detalle y el mapa.',
    'cancelado' => 'Tu pedido fue cancelado.',
    'cancelacion_error' => 'Solo puedes cancelar pedidos pendientes que te pertenezcan.',
    'sesion' => 'La sesión expiró. Intenta nuevamente.',
    'error' => 'No se pudo completar la acción. Intenta nuevamente.',
    'no_encontrado' => 'No encontramos ese pedido en tu cuenta.',
];
$mensaje = $mensajes[$_GET['resultado'] ?? ''] ?? '';
$estados = [
    'pendiente' => 'Pendiente',
    'confirmado' => 'Confirmado',
    'preparando' => 'En preparación',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pedidos - Lechonería San Pernil PRS</title>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <link rel="stylesheet" href="../assets/css/cliente-pedidos.css">
</head>
<body>
<?php require __DIR__ . '/parciales/navegacion-cliente.php'; ?>
<main class="pagina-cliente">
    <section class="tarjeta-cliente">
        <h1>Tus pedidos, a un vistazo</h1>
        <?php if ($errorCarga !== ''): ?>
            <p class="alerta-cliente alerta-error"><?php echo $esc($errorCarga); ?></p>
        <?php elseif ($mensaje !== ''): ?>
            <p class="alerta-cliente"><?php echo $esc($mensaje); ?></p>
        <?php endif; ?>

        <?php if (!$errorCarga && $pedidos): ?>
            <div class="lista-pedidos">
                <?php foreach ($pedidos as $pedido): ?>
                    <article class="pedido-cliente">
                        <div class="pedido-cabecera">
                            <h2>Pedido #<?php echo (int) $pedido['id']; ?></h2>
                            <span class="estado-pedido"><?php echo $esc($estados[$pedido['estado']] ?? ucfirst($pedido['estado'])); ?></span>
                        </div>
                        <p><strong>Fecha:</strong> <?php echo $esc($pedido['fecha']); ?></p>
                        <p><strong>Entrega:</strong> <?php echo $esc(TIPOS_ENTREGA_PEDIDO[$pedido['tipo_entrega']] ?? 'Sin especificar'); ?></p>
                        <p><strong>Pago:</strong> <?php echo $esc(METODOS_PAGO_PEDIDO[$pedido['metodo_pago']] ?? 'Sin especificar'); ?>
                            — <?php echo $esc(ESTADOS_PAGO_PEDIDO[$pedido['estado_pago']] ?? 'Pendiente'); ?></p>
                        <?php if ($pedido['tipo_entrega'] === 'domicilio' && !empty($pedido['direccion_entrega'])): ?>
                            <p><strong>Dirección:</strong> <?php echo $esc($pedido['direccion_entrega']); ?></p>
                        <?php endif; ?>
                        <p class="total-pedido">Total: COP $<?php echo number_format((float) $pedido['total'], 0, ',', '.'); ?></p>
                        <div class="pedido-acciones">
                            <a class="boton-cliente" href="ver_pedido.php?id=<?php echo (int) $pedido['id']; ?>">Ver pedido y ubicación</a>
                            <?php if ($pedido['estado'] === 'pendiente'): ?>
                                <form action="../controladores/cancelar_pedido.php" method="POST" onsubmit="return confirm('¿Quieres cancelar este pedido?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                                    <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido['id']; ?>">
                                    <button class="boton-peligro" type="submit">Cancelar pedido</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php elseif (!$errorCarga): ?>
            <p>Aún no tienes pedidos. Cuando hagas uno, podrás consultar aquí su estado y sus detalles.</p>
            <a class="boton-cliente" href="hacer_pedido.php">Explora el menú</a>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
