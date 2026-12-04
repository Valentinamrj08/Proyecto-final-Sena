<?php
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('cliente');
require_once __DIR__ . '/../configuraciones/pedidos.php';
require_once __DIR__ . '/../configuraciones/conexion.php';

$esc = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$errorCarga = '';
try {
    $productos = $conexion->query(
        'SELECT id, nombre, descripcion, categoria, imagen, precio
         FROM productos
         WHERE disponible = 1
         ORDER BY categoria DESC, nombre'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error al cargar productos para pedido: ' . $e->getMessage());
    $productos = [];
    $errorCarga = 'No se pudo cargar el menú. Intenta nuevamente más tarde.';
}

$mensajes = [
    'vacio' => 'Selecciona al menos un producto y su cantidad.',
    'error' => 'No se pudo registrar el pedido. Revisa el menú e inténtalo otra vez.',
    'sesion' => 'La sesión expiró. Intenta nuevamente.',
    'datos' => 'Revisa tu teléfono, la entrega, la dirección y el método de pago.',
];
$mensaje = $mensajes[$_GET['resultado'] ?? ''] ?? '';
$mapaLocal = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(UBICACION_LOCAL_MAPA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hacer pedido - Lechonería San Pernil PRS</title>
    <link rel="stylesheet" href="../assets/css/fondo-dinamico.css">
    <link rel="stylesheet" href="../assets/css/cliente-pedidos.css">
</head>
<body>
<?php require __DIR__ . '/parciales/navegacion-cliente.php'; ?>
<main class="pagina-cliente menu-pedido">
    <section class="tarjeta-cliente">
        <h1>Arma tu pedido</h1>
        <p>Elige tus favoritos y completa los detalles de entrega y pago.</p>
        <?php if ($errorCarga !== ''): ?>
            <p class="alerta-cliente alerta-error"><?php echo $esc($errorCarga); ?></p>
        <?php elseif ($mensaje !== ''): ?>
            <p class="alerta-cliente alerta-error"><?php echo $esc($mensaje); ?></p>
        <?php endif; ?>

        <?php if (!$errorCarga && $productos): ?>
            <form id="formulario-pedido" class="formulario-pedido" action="../controladores/crear_pedido.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $esc(tokenCsrf()); ?>">
                <ol class="progreso-pedido" aria-label="Pasos para completar el pedido">
                    <li data-progreso="1" aria-current="step">1. Productos</li>
                    <li data-progreso="2">2. Entrega y pago</li>
                    <li data-progreso="3">3. Confirmar</li>
                </ol>

                <section class="paso-pedido" data-paso="1">
                    <h2>1. Elige tus sabores</h2>
                    <?php
                    $bebidas = array_values(array_filter($productos, static fn($producto) => ($producto['categoria'] ?? 'comida') === 'bebida'));
                    $comidas = array_values(array_filter($productos, static fn($producto) => ($producto['categoria'] ?? 'comida') !== 'bebida'));
                    ?>
                    <?php foreach ([['Comidas', $comidas], ['Bebidas', $bebidas]] as [$tituloSeccion, $productosSeccion]): ?>
                        <?php if ($productosSeccion): ?>
                    <section class="seccion-menu-cliente">
                        <h3><?php echo $esc($tituloSeccion); ?></h3>
                        <div class="productos-cliente">
                        <?php foreach ($productosSeccion as $producto): ?>
                            <article class="producto-cliente<?php echo ($producto['categoria'] ?? 'comida') === 'bebida' ? ' producto-bebida' : ''; ?>">
                                <?php if (!empty($producto['imagen'])): ?>
                                    <img src="../<?php echo $esc($producto['imagen']); ?>" alt="<?php echo $esc($producto['nombre']); ?>">
                                <?php else: ?>
                                    <div class="producto-sin-imagen">Foto próximamente</div>
                                <?php endif; ?>
                                <h3><?php echo $esc($producto['nombre']); ?></h3>
                                <p><?php echo $esc($producto['descripcion']); ?></p>
                                <p><strong>COP $<?php echo number_format((float) $producto['precio'], 0, ',', '.'); ?></strong></p>
                                <label>
                                    Cantidad
                                    <input type="number" name="productos[<?php echo (int) $producto['id']; ?>]" min="0" max="20" value="0" data-precio="<?php echo (int) $producto['precio']; ?>">
                                </label>
                            </article>
                        <?php endforeach; ?>
                        </div>
                    </section>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <p id="aviso-productos" class="alerta-cliente" aria-live="polite">Elige al menos un producto para continuar.</p>
                    <button class="boton-cliente boton-paso" type="button" data-siguiente="2" hidden>Continuar a entrega</button>
                </section>

                <section class="paso-pedido" data-paso="2">
                    <h2>2. Entrega y pago</h2>
                    <div class="datos-pedido-cliente">
                        <label for="telefono">Teléfono de contacto
                            <input id="telefono" name="telefono" type="tel" maxlength="20" autocomplete="tel" placeholder="310 123 4567" required>
                        </label>
                        <label for="tipo_entrega">¿Cómo quieres recibir el pedido?
                            <select id="tipo_entrega" name="tipo_entrega" required>
                                <?php foreach (TIPOS_ENTREGA_PEDIDO as $codigo => $nombre): ?>
                                    <option value="<?php echo $esc($codigo); ?>" <?php echo $codigo === 'recoger' ? 'selected' : ''; ?>><?php echo $esc($nombre); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label id="grupo-direccion" for="direccion">
                            Dirección para domicilio
                            <input id="direccion" name="direccion" type="text" maxlength="255" autocomplete="street-address" placeholder="Barrio, calle y número">
                            <span class="ayuda-cliente">Obligatoria si eliges domicilio.</span>
                        </label>
                        <label for="metodo_pago">Método de pago
                            <select id="metodo_pago" name="metodo_pago" required>
                                <?php foreach (METODOS_PAGO_PEDIDO as $codigo => $nombre): ?>
                                    <option value="<?php echo $esc($codigo); ?>" <?php echo $codigo === 'efectivo' ? 'selected' : ''; ?>><?php echo $esc($nombre); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <p class="ayuda-cliente">
                        El domicilio tiene un costo fijo de COP $<?php echo number_format(COSTO_DOMICILIO_COP, 0, ',', '.'); ?>.
                        Los pagos por Nequi se confirman manualmente.
                        <a href="<?php echo $esc($mapaLocal); ?>" target="_blank" rel="noopener noreferrer">Ver ubicación aproximada del local</a>.
                        <?php echo $esc(UBICACION_LOCAL_REFERENCIA); ?>
                    </p>
                    <div class="acciones-paso">
                        <button class="boton-secundario boton-paso" type="button" data-anterior="1" hidden>Volver a productos</button>
                        <button class="boton-cliente boton-paso" type="button" data-siguiente="3" hidden>Revisar pedido</button>
                    </div>
                </section>

                <section class="paso-pedido" data-paso="3">
                    <h2>3. Revisa tu pedido</h2>
                    <ul id="resumen-productos" class="resumen-productos" aria-live="polite"></ul>
                    <div class="resumen-datos">
                        <p id="resumen-entrega"></p>
                        <p id="resumen-direccion"></p>
                        <p id="resumen-telefono"></p>
                        <p id="resumen-pago"></p>
                    </div>
                    <p id="resumen-total" class="total-pedido"></p>
                    <p class="ayuda-cliente">Al confirmar, tu pedido aparecerá en “Mis pedidos” para que puedas consultarlo.</p>
                    <div class="acciones-paso">
                        <button class="boton-secundario boton-paso" type="button" data-anterior="2" hidden>Editar entrega</button>
                        <button class="boton-cliente" type="submit">Confirmar pedido</button>
                    </div>
                </section>
            </form>
        <?php elseif (!$errorCarga): ?>
            <p class="alerta-cliente">Por el momento no hay productos disponibles. Vuelve pronto.</p>
        <?php endif; ?>
    </section>
</main>
<script>
const formularioPedido = document.getElementById('formulario-pedido');
const tipoEntrega = document.getElementById('tipo_entrega');
const direccion = document.getElementById('direccion');
const grupoDireccion = document.getElementById('grupo-direccion');
if (tipoEntrega && direccion) {
    const actualizarDireccionRequerida = () => {
        direccion.required = tipoEntrega.value === 'domicilio';
        grupoDireccion.hidden = !direccion.required;
    };
    tipoEntrega.addEventListener('change', actualizarDireccionRequerida);
    actualizarDireccionRequerida();
}

if (formularioPedido) {
    const pasosPedido = Array.from(formularioPedido.querySelectorAll('[data-paso]'));
    const productos = Array.from(formularioPedido.querySelectorAll('input[data-precio]'));
    const botonSiguienteProductos = formularioPedido.querySelector('[data-siguiente="2"]');
    const avisoProductos = document.getElementById('aviso-productos');
    const botonConfirmar = formularioPedido.querySelector('button[type="submit"]');
    const formatoPesos = new Intl.NumberFormat('es-CO');

    formularioPedido.classList.add('formulario-pedido--guiado');
    botonConfirmar.hidden = true;
    formularioPedido.querySelectorAll('.boton-paso').forEach((boton) => {
        boton.hidden = false;
    });

    const tieneProductos = () => productos.some((producto) => Number(producto.value) > 0);
    const mostrarPaso = (numero) => {
        pasosPedido.forEach((paso) => {
            paso.hidden = Number(paso.dataset.paso) !== numero;
        });
        formularioPedido.querySelectorAll('[data-progreso]').forEach((indicador) => {
            const numeroPaso = Number(indicador.dataset.progreso);
            const activo = numeroPaso === numero;
            indicador.classList.toggle('paso-activo', activo);
            indicador.classList.toggle('paso-completado', numeroPaso < numero);
            if (activo) {
                indicador.setAttribute('aria-current', 'step');
            } else {
                indicador.removeAttribute('aria-current');
            }
        });
        botonConfirmar.hidden = numero !== 3;
        pasosPedido.find((paso) => Number(paso.dataset.paso) === numero).querySelector('h2').scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'start',
        });
    };

    const actualizarSeleccion = () => {
        const seleccionValida = tieneProductos();
        botonSiguienteProductos.disabled = !seleccionValida;
        avisoProductos.hidden = seleccionValida;
    };

    const mostrarResumen = () => {
        const lista = document.getElementById('resumen-productos');
        lista.replaceChildren();
        let total = 0;

        productos.forEach((producto) => {
            const cantidad = Number(producto.value);
            if (cantidad <= 0) {
                return;
            }
            const nombre = producto.closest('.producto-cliente').querySelector('h3').textContent.trim();
            const subtotal = cantidad * Number(producto.dataset.precio);
            total += subtotal;
            const elemento = document.createElement('li');
            elemento.textContent = `${cantidad} × ${nombre} — COP $${formatoPesos.format(subtotal)}`;
            lista.append(elemento);
        });

        const esDomicilio = tipoEntrega.value === 'domicilio';
        if (esDomicilio) {
            total += <?php echo (int) COSTO_DOMICILIO_COP; ?>;
        }
        document.getElementById('resumen-entrega').textContent = `Entrega: ${tipoEntrega.selectedOptions[0].text}`;
        document.getElementById('resumen-direccion').textContent = esDomicilio ? `Dirección: ${direccion.value.trim()}` : '';
        document.getElementById('resumen-telefono').textContent = `Teléfono: ${document.getElementById('telefono').value.trim()}`;
        document.getElementById('resumen-pago').textContent = `Pago: ${document.getElementById('metodo_pago').selectedOptions[0].text}`;
        document.getElementById('resumen-total').textContent = `Total: COP $${formatoPesos.format(total)}`;
    };

    productos.forEach((producto) => producto.addEventListener('input', actualizarSeleccion));
    actualizarSeleccion();

    formularioPedido.querySelectorAll('[data-siguiente]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const siguiente = Number(boton.dataset.siguiente);
            if (siguiente === 2) {
                if (!tieneProductos()) {
                    avisoProductos.hidden = false;
                    return;
                }
            } else if (siguiente === 3) {
                if (!formularioPedido.reportValidity()) {
                    return;
                }
                mostrarResumen();
            }
            mostrarPaso(siguiente);
        });
    });

    formularioPedido.querySelectorAll('[data-anterior]').forEach((boton) => {
        boton.addEventListener('click', () => mostrarPaso(Number(boton.dataset.anterior)));
    });

    mostrarPaso(1);
}
</script>
</body>
</html>
