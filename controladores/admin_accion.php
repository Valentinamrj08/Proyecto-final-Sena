<?php
/**
 * Controlador central de acciones administrativas (requiere rol 'admin' y token CSRF).
 * Gestiona productos (crear, editar, imagen y disponibilidad), estados de pedidos,
 * estados de pago y moderación de reseñas.
 */
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('admin', '../vistas/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/admin.php');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/admin.php?resultado=sesion');
    exit();
}

require_once __DIR__ . '/../configuraciones/conexion.php';
require_once __DIR__ . '/../configuraciones/imagenes_productos.php';
require_once __DIR__ . '/../configuraciones/pedidos.php';
$accion = $_POST['accion'] ?? '';
$imagenNueva = null;

try {
    // --- Gestión de productos ---
    if ($accion === 'crear_producto') {
        $nombreIngresado = $_POST['nombre'] ?? '';
        $descripcionIngresada = $_POST['descripcion'] ?? '';
        $categoria = $_POST['categoria'] ?? 'comida';
        $precio = filter_var($_POST['precio'] ?? null, FILTER_VALIDATE_INT);

        if (!is_string($nombreIngresado) || !is_string($descripcionIngresada)
            || !in_array($categoria, ['comida', 'bebida'], true)) {
            throw new InvalidArgumentException('Datos inválidos de producto.');
        }

        $nombre = trim($nombreIngresado);
        $descripcion = trim($descripcionIngresada);
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 150
            || mb_strlen($descripcion, 'UTF-8') > 1000
            || $precio === false || $precio < 1 || $precio > 99999999) {
            throw new InvalidArgumentException('Datos inválidos de producto.');
        }

        $imagenNueva = guardarImagenProducto($_FILES['imagen'] ?? []);
        $insertar = $conexion->prepare(
            'INSERT INTO productos (nombre, descripcion, categoria, imagen, precio)
             VALUES (:nombre, :descripcion, :categoria, :imagen, :precio)'
        );
        $insertar->execute([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'categoria' => $categoria,
            'imagen' => $imagenNueva,
            'precio' => $precio,
        ]);
        // Evita borrar la imagen en el catch si la inserción en BD ya fue exitosa
        $imagenNueva = null;
        header('Location: ../vistas/admin.php?resultado=producto');
        exit();
    }

    if ($accion === 'actualizar_producto') {
        $productoId = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT);
        $nombreIngresado = $_POST['nombre'] ?? '';
        $descripcionIngresada = $_POST['descripcion'] ?? '';
        $categoria = $_POST['categoria'] ?? 'comida';
        $precio = filter_var($_POST['precio'] ?? null, FILTER_VALIDATE_INT);

        if ($productoId === false || $productoId < 1
            || !is_string($nombreIngresado) || !is_string($descripcionIngresada)
            || !in_array($categoria, ['comida', 'bebida'], true)) {
            throw new InvalidArgumentException('Datos inválidos de producto.');
        }

        $nombre = trim($nombreIngresado);
        $descripcion = trim($descripcionIngresada);
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 150
            || mb_strlen($descripcion, 'UTF-8') > 1000
            || $precio === false || $precio < 1 || $precio > 99999999) {
            throw new InvalidArgumentException('Datos inválidos de producto.');
        }

        $buscar = $conexion->prepare('SELECT id FROM productos WHERE id = :id LIMIT 1');
        $buscar->execute(['id' => $productoId]);
        if ($buscar->fetchColumn() === false) {
            throw new InvalidArgumentException('El producto no existe.');
        }

        $actualizar = $conexion->prepare(
            'UPDATE productos
             SET nombre = :nombre, descripcion = :descripcion, categoria = :categoria, precio = :precio
             WHERE id = :id'
        );
        $actualizar->execute([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'categoria' => $categoria,
            'precio' => $precio,
            'id' => $productoId,
        ]);
        header('Location: ../vistas/admin.php?resultado=producto_actualizado');
        exit();
    }

    if ($accion === 'actualizar_imagen') {
        $productoId = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$productoId || $productoId < 1) {
            throw new InvalidArgumentException('Producto no válido.');
        }

        $buscar = $conexion->prepare('SELECT imagen FROM productos WHERE id = :id LIMIT 1');
        $buscar->execute(['id' => $productoId]);
        $imagenAnterior = $buscar->fetchColumn();
        if ($imagenAnterior === false) {
            throw new InvalidArgumentException('El producto no existe.');
        }

        $imagenNueva = guardarImagenProducto($_FILES['imagen'] ?? []);
        $actualizar = $conexion->prepare('UPDATE productos SET imagen = :imagen WHERE id = :id');
        $actualizar->execute(['imagen' => $imagenNueva, 'id' => $productoId]);
        eliminarImagenProducto(is_string($imagenAnterior) ? $imagenAnterior : null);
        $imagenNueva = null;
        header('Location: ../vistas/admin.php?resultado=imagen_actualizada');
        exit();
    }

    if ($accion === 'alternar_producto') {
        $productoId = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT);
        $disponible = filter_var($_POST['disponible'] ?? null, FILTER_VALIDATE_INT);
        if (!$productoId || !in_array($disponible, [0, 1], true)) {
            throw new InvalidArgumentException('Datos inválidos de disponibilidad.');
        }

        $actualizar = $conexion->prepare('UPDATE productos SET disponible = :disponible WHERE id = :id');
        $actualizar->execute(['disponible' => $disponible, 'id' => $productoId]);
        header('Location: ../vistas/admin.php?resultado=disponibilidad');
        exit();
    }

    // --- Gestión de pedidos y pagos ---
    if ($accion === 'actualizar_pedido') {
        $pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
        $estado = $_POST['estado'] ?? '';
        $estados = ['pendiente', 'confirmado', 'preparando', 'entregado', 'cancelado'];
        if (!$pedidoId || !in_array($estado, $estados, true)) {
            throw new InvalidArgumentException('Datos inválidos de pedido.');
        }

        $conexion->beginTransaction();
        $buscarEstado = $conexion->prepare('SELECT estado FROM pedidos WHERE id = :id FOR UPDATE');
        $buscarEstado->execute(['id' => $pedidoId]);
        $estadoAnterior = $buscarEstado->fetchColumn();
        if ($estadoAnterior === false) {
            $conexion->rollBack();
            throw new InvalidArgumentException('El pedido no existe.');
        }

        // Solo inserta en el historial cuando el estado realmente cambia
        if ($estadoAnterior !== $estado) {
            $actualizar = $conexion->prepare('UPDATE pedidos SET estado = :estado WHERE id = :id');
            $actualizar->execute(['estado' => $estado, 'id' => $pedidoId]);
            $registrarEstado = $conexion->prepare(
                'INSERT INTO historial_pedido (pedido_id, estado, usuario_id)
                 VALUES (:pedido_id, :estado, :usuario_id)'
            );
            $registrarEstado->execute([
                'pedido_id' => $pedidoId,
                'estado' => $estado,
                'usuario_id' => $_SESSION['usuario_id'],
            ]);
        }
        $conexion->commit();
        header('Location: ../vistas/admin.php?resultado=estado');
        exit();
    }

    if ($accion === 'actualizar_pago') {
        $pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
        $estadoPago = $_POST['estado_pago'] ?? '';
        if (!$pedidoId || !is_string($estadoPago) || !isset(ESTADOS_PAGO_PEDIDO[$estadoPago])) {
            throw new InvalidArgumentException('Datos inválidos de pago.');
        }

        $buscarPago = $conexion->prepare('SELECT estado_pago FROM pedidos WHERE id = :id LIMIT 1');
        $buscarPago->execute(['id' => $pedidoId]);
        if ($buscarPago->fetchColumn() === false) {
            throw new InvalidArgumentException('El pedido no existe.');
        }

        $actualizarPago = $conexion->prepare('UPDATE pedidos SET estado_pago = :estado_pago WHERE id = :id');
        $actualizarPago->execute(['estado_pago' => $estadoPago, 'id' => $pedidoId]);
        header('Location: ../vistas/admin.php?resultado=pago');
        exit();
    }

    // --- Moderación de reseñas ---
    if ($accion === 'moderar_resena') {
        $resenaId = filter_var($_POST['resena_id'] ?? null, FILTER_VALIDATE_INT);
        $estadoResena = $_POST['estado_resena'] ?? '';
        if (!$resenaId || !in_array($estadoResena, ['aprobada', 'rechazada'], true)) {
            throw new InvalidArgumentException('Datos inválidos de reseña.');
        }

        $buscarResena = $conexion->prepare('SELECT id FROM resenas WHERE id = :id LIMIT 1');
        $buscarResena->execute(['id' => $resenaId]);
        if ($buscarResena->fetchColumn() === false) {
            throw new InvalidArgumentException('La reseña no existe.');
        }

        $moderarResena = $conexion->prepare('UPDATE resenas SET estado = :estado WHERE id = :id');
        $moderarResena->execute(['estado' => $estadoResena, 'id' => $resenaId]);
        header('Location: ../vistas/admin.php?resultado=resena');
        exit();
    }

    throw new InvalidArgumentException('Acción no reconocida.');
} catch (InvalidArgumentException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    if ($imagenNueva !== null) {
        eliminarImagenProducto($imagenNueva);
    }
    header('Location: ../vistas/admin.php?resultado=error');
    exit();
} catch (ImagenProductoException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    if ($imagenNueva !== null) {
        eliminarImagenProducto($imagenNueva);
    }
    header('Location: ../vistas/admin.php?resultado=imagen_error');
    exit();
} catch (RuntimeException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    if ($imagenNueva !== null) {
        eliminarImagenProducto($imagenNueva);
    }
    error_log('Error al guardar imagen de producto: ' . $e->getMessage());
    header('Location: ../vistas/admin.php?resultado=imagen_error');
    exit();
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    if ($imagenNueva !== null) {
        eliminarImagenProducto($imagenNueva);
    }
    error_log('Error en acción administrativa: ' . $e->getMessage());
    header('Location: ../vistas/admin.php?resultado=error');
    exit();
}
