<?php
require_once __DIR__ . '/../configuraciones/auth.php';
require_once __DIR__ . '/../configuraciones/pedidos.php';
require_once __DIR__ . '/../configuraciones/conexion.php';
exigirRol('cliente');

$esc = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$resenasAprobadas = [];
$resumenResenas = ['promedio' => 0, 'cantidad' => 0];
$errorResenas = '';
try {
    $resumenResenas = $conexion->query(
        "SELECT ROUND(AVG(calificacion), 1) AS promedio, COUNT(*) AS cantidad
         FROM resenas WHERE estado = 'aprobada'"
    )->fetch(PDO::FETCH_ASSOC);
    $resumenResenas['promedio'] = (float) ($resumenResenas['promedio'] ?? 0);
    $resumenResenas['cantidad'] = (int) ($resumenResenas['cantidad'] ?? 0);
    $resenasAprobadas = $conexion->query(
        "SELECT r.calificacion, r.comentario, r.fecha_creacion, u.nombre AS cliente_nombre
         FROM resenas r
         JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.estado = 'aprobada'
         ORDER BY r.fecha_creacion DESC
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error al cargar reseñas publicadas: ' . $e->getMessage());
    $errorResenas = 'Las opiniones no están disponibles en este momento.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Lechonería San Pernil PRS</title>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <link rel="stylesheet" href="../assets/css/cliente-pedidos.css">
</head>
<body>
<?php require __DIR__ . '/parciales/navegacion-cliente.php'; ?>
<main class="inicio-cliente">
    <section class="hero-cliente">
        <div class="hero-contenido">
            <span class="hero-etiqueta">Lechonería San Pernil PRS</span>
            <h1>El sabor de Cite,<br><em>hecho tradición.</em></h1>
            <p>Hola, <?php echo $esc($_SESSION['usuario_nombre'] ?? 'cliente'); ?>. ¿Qué te gustaría disfrutar hoy?</p>
            <div class="hero-acciones">
                <a class="boton-cliente hero-boton" href="hacer_pedido.php">Explorar el menú <span aria-hidden="true">→</span></a>
                <a class="hero-enlace" href="mis_pedidos.php">Seguir mis pedidos <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>

    <div class="contenido-inicio">
        <section class="seccion-inicio">
            <div class="seccion-cabecera">
                <span>Para disfrutar a tu manera</span>
                <h2>¿Qué te gustaría hacer hoy?</h2>
                <p>Explora el menú, revisa tus pedidos o consulta nuestras ubicaciones.</p>
            </div>
            <div class="acciones-cliente">
                <article class="tarjeta-cliente accion-cliente">
                    <h2>Descubre nuestros sabores</h2>
                    <p>Conoce las preparaciones de la casa y elige qué quieres disfrutar.</p>
                    <a class="boton-cliente" href="hacer_pedido.php">Explorar el menú <span aria-hidden="true">→</span></a>
                </article>
                <article class="tarjeta-cliente accion-cliente">
                    <h2>Tus pedidos, a un vistazo</h2>
                    <p>Consulta el estado, el detalle y la información de entrega de cada pedido.</p>
                    <a class="boton-cliente" href="mis_pedidos.php">Seguir mis pedidos <span aria-hidden="true">→</span></a>
                </article>
                <article id="ubicacion" class="tarjeta-cliente accion-cliente">
                    <h2>Nuestras ubicaciones</h2>
                    <div class="ubicacion-lista-cliente">
                        <div class="ubicacion-resumen">
                            <h3>San Pernil PRS · Cite</h3>
                            <p>Vía Vado Real–Barbosa, sector Cite, Barbosa, Santander.</p>
                            <a href="https://maps.app.goo.gl/qYtyhL8CCqsL6HAo9" target="_blank" rel="noopener noreferrer">
                                Ver mapa y ruta <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                        <div class="ubicacion-resumen">
                            <h3>Lechonería San Pernil · San Bernardo</h3>
                            <p>Calle 2, barrio San Bernardo, localidad Santa Fe, Bogotá D.C.</p>
                            <a href="https://maps.app.goo.gl/ztdPrfHfcb2ovGbW9" target="_blank" rel="noopener noreferrer">
                                Ver mapa y ruta <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </section>
        <section class="tarjeta-cliente resenas-inicio">
            <div class="seccion-cabecera">
                <span>Opiniones de clientes</span>
                <h2>Lo que dicen nuestros clientes</h2>
            </div>
            <?php if ($errorResenas !== ''): ?>
                <p class="alerta-cliente alerta-error"><?php echo $esc($errorResenas); ?></p>
            <?php elseif (!$resenasAprobadas): ?>
                <p>Aún no hay opiniones publicadas. Después de recibir tu pedido podrás dejar una reseña.</p>
            <?php else: ?>
                <p class="promedio-resenas"><?php echo number_format($resumenResenas['promedio'], 1, ',', '.'); ?>/5
                    <span>basado en <?php echo $resumenResenas['cantidad']; ?> reseñas aprobadas</span>
                </p>
                <div class="lista-pedidos">
                    <?php foreach ($resenasAprobadas as $resena): ?>
                        <?php
                        $partesNombre = preg_split('/\s+/', trim((string) $resena['cliente_nombre']));
                        $nombreVisible = $partesNombre[0] ?? 'Cliente';
                        ?>
                        <article class="pedido-cliente resena-cliente">
                            <strong><?php echo (int) $resena['calificacion']; ?>/5 — <?php echo $esc($nombreVisible); ?></strong>
                            <?php if ($resena['comentario'] !== ''): ?><p><?php echo $esc($resena['comentario']); ?></p><?php endif; ?>
                            <small><?php echo $esc($resena['fecha_creacion']); ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<footer class="pie-cliente">
    <strong>Lechonería San Pernil PRS</strong>
    <span>El sabor de Cite, hecho tradición.</span>
</footer>
</body>
</html>
