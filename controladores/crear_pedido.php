<?php
/**
 * Registra un nuevo pedido del cliente autenticado.
 * Valida datos de contacto, entrega, método de pago y cantidades; calcula el total
 * con precios reales de la base de datos y guarda pedido, historial y detalle en transacción.
 */
require_once __DIR__ . '/../configuraciones/auth.php';
require_once __DIR__ . '/../configuraciones/pedidos.php';
exigirRol('cliente', '../vistas/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/hacer_pedido.php');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/hacer_pedido.php?resultado=sesion');
    exit();
}

$telefonoIngresado = $_POST['telefono'] ?? '';
$tipoEntrega = $_POST['tipo_entrega'] ?? '';
$direccionIngresada = $_POST['direccion'] ?? '';
$metodoPago = $_POST['metodo_pago'] ?? '';
if (!is_string($telefonoIngresado) || !is_string($tipoEntrega)
    || !is_string($direccionIngresada) || !is_string($metodoPago)) {
    header('Location: ../vistas/hacer_pedido.php?resultado=datos');
    exit();
}

$telefono = trim($telefonoIngresado);
$digitosTelefono = preg_replace('/\D+/', '', $telefono);
$direccion = trim($direccionIngresada);
if (preg_match('/^\+?[0-9\s().-]{7,20}$/D', $telefono) !== 1
    || strlen($digitosTelefono) < 7 || strlen($digitosTelefono) > 15
    || !isset(TIPOS_ENTREGA_PEDIDO[$tipoEntrega])
    || !isset(METODOS_PAGO_PEDIDO[$metodoPago])
    || mb_strlen($direccion, 'UTF-8') > 255
    || ($tipoEntrega === 'domicilio' && $direccion === '')) {
    header('Location: ../vistas/hacer_pedido.php?resultado=datos');
    exit();
}

$seleccion = $_POST['productos'] ?? [];
if (!is_array($seleccion) || !$seleccion) {
    header('Location: ../vistas/hacer_pedido.php?resultado=vacio');
    exit();
}

// Filtra productos seleccionados con cantidades válidas (máximo 20 unidades por producto)
$cantidades = [];
foreach ($seleccion as $productoId => $cantidad) {
    $productoId = filter_var($productoId, FILTER_VALIDATE_INT);
    $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);
    if (!$productoId || $cantidad === false || $cantidad < 0 || $cantidad > 20) {
        header('Location: ../vistas/hacer_pedido.php?resultado=error');
        exit();
    }
    if ($cantidad > 0) {
        $cantidades[$productoId] = $cantidad;
    }
}

if (!$cantidades) {
    header('Location: ../vistas/hacer_pedido.php?resultado=vacio');
    exit();
}

if (count($cantidades) > 30) {
    header('Location: ../vistas/hacer_pedido.php?resultado=error');
    exit();
}

require_once __DIR__ . '/../configuraciones/conexion.php';

try {
    $conexion->beginTransaction();
    $productoConsulta = $conexion->prepare(
        'SELECT id, precio FROM productos WHERE id = :id AND disponible = 1'
    );
    $productos = [];
    $total = 0;
    $costoDomicilio = $tipoEntrega === 'domicilio' ? COSTO_DOMICILIO_COP : 0;

    // Consulta cada precio desde la base de datos para evitar manipulación desde el formulario
    foreach ($cantidades as $productoId => $cantidad) {
        $productoConsulta->execute(['id' => $productoId]);
        $producto = $productoConsulta->fetch(PDO::FETCH_ASSOC);
        if (!$producto) {
            throw new RuntimeException('Producto no disponible.');
        }
        $producto['cantidad'] = $cantidad;
        $productos[] = $producto;
        $total += (float) $producto['precio'] * $cantidad;
    }

    $total += $costoDomicilio;
    $crearPedido = $conexion->prepare(
        "INSERT INTO pedidos
            (usuario_id, total, estado, telefono_contacto, tipo_entrega, direccion_entrega, metodo_pago, costo_domicilio)
         VALUES
            (:usuario_id, :total, 'pendiente', :telefono, :tipo_entrega, :direccion, :metodo_pago, :costo_domicilio)"
    );
    $crearPedido->execute([
        'usuario_id' => $_SESSION['usuario_id'],
        'total' => number_format($total, 2, '.', ''),
        'telefono' => $telefono,
        'tipo_entrega' => $tipoEntrega,
        'direccion' => $tipoEntrega === 'domicilio' ? $direccion : null,
        'metodo_pago' => $metodoPago,
        'costo_domicilio' => number_format($costoDomicilio, 2, '.', ''),
    ]);
    $pedidoId = (int) $conexion->lastInsertId();

    $registrarEstadoInicial = $conexion->prepare(
        'INSERT INTO historial_pedido (pedido_id, estado, usuario_id)
         VALUES (:pedido_id, :estado, :usuario_id)'
    );
    $registrarEstadoInicial->execute([
        'pedido_id' => $pedidoId,
        'estado' => 'pendiente',
        'usuario_id' => $_SESSION['usuario_id'],
    ]);

    // Guarda el precio unitario vigente al momento de la compra en el detalle
    $crearDetalle = $conexion->prepare(
        'INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_unitario)
         VALUES (:pedido_id, :producto_id, :cantidad, :precio_unitario)'
    );
    foreach ($productos as $producto) {
        $crearDetalle->execute([
            'pedido_id' => $pedidoId,
            'producto_id' => $producto['id'],
            'cantidad' => $producto['cantidad'],
            'precio_unitario' => $producto['precio'],
        ]);
    }

    $conexion->commit();
    header('Location: ../vistas/mis_pedidos.php?resultado=creado');
    exit();
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al crear pedido: ' . $e->getMessage());
    header('Location: ../vistas/hacer_pedido.php?resultado=error');
    exit();
} catch (RuntimeException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    header('Location: ../vistas/hacer_pedido.php?resultado=error');
    exit();
}
