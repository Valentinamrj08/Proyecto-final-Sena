<?php
/**
 * Guarda o reenvía la reseña de un pedido entregado perteneciente al cliente.
 * Bloquea el registro del pedido durante la transacción para evitar reseñas duplicadas.
 */
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('cliente', '../vistas/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/mis_pedidos.php');
    exit();
}

$pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
if ($pedidoId === false || $pedidoId < 1) {
    header('Location: ../vistas/mis_pedidos.php?resultado=no_encontrado');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=sesion');
    exit();
}

$calificacion = filter_var($_POST['calificacion'] ?? null, FILTER_VALIDATE_INT);
$comentarioIngresado = $_POST['comentario'] ?? '';
if ($calificacion === false || $calificacion < 1 || $calificacion > 5
    || !is_string($comentarioIngresado)) {
    header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_datos');
    exit();
}

$comentario = trim($comentarioIngresado);
if (mb_strlen($comentario, 'UTF-8') > 1000) {
    header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_datos');
    exit();
}

require_once __DIR__ . '/../configuraciones/conexion.php';

try {
    $conexion->beginTransaction();
    // Bloquea la fila del pedido para verificar su estado de forma segura bajo concurrencia
    $buscarPedido = $conexion->prepare(
        'SELECT estado FROM pedidos
         WHERE id = :pedido_id AND usuario_id = :usuario_id
         FOR UPDATE'
    );
    $buscarPedido->execute([
        'pedido_id' => $pedidoId,
        'usuario_id' => $_SESSION['usuario_id'],
    ]);
    $estadoPedido = $buscarPedido->fetchColumn();
    if ($estadoPedido !== 'entregado') {
        $conexion->rollBack();
        $resultado = $estadoPedido === false ? 'no_encontrado' : 'resena_no_entregado';
        header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=' . $resultado);
        exit();
    }

    $buscarResena = $conexion->prepare(
        'SELECT id, estado FROM resenas
         WHERE pedido_id = :pedido_id AND usuario_id = :usuario_id
         LIMIT 1'
    );
    $buscarResena->execute([
        'pedido_id' => $pedidoId,
        'usuario_id' => $_SESSION['usuario_id'],
    ]);
    $resena = $buscarResena->fetch(PDO::FETCH_ASSOC);

    // Solo permite volver a enviar una reseña si la anterior fue rechazada en moderación
    if ($resena && $resena['estado'] !== 'rechazada') {
        $conexion->rollBack();
        header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_existente');
        exit();
    }

    if ($resena) {
        $guardarResena = $conexion->prepare(
            "UPDATE resenas
             SET calificacion = :calificacion, comentario = :comentario, estado = 'pendiente'
             WHERE id = :id AND usuario_id = :usuario_id"
        );
        $guardarResena->execute([
            'calificacion' => $calificacion,
            'comentario' => $comentario,
            'id' => $resena['id'],
            'usuario_id' => $_SESSION['usuario_id'],
        ]);
    } else {
        $guardarResena = $conexion->prepare(
            "INSERT INTO resenas (pedido_id, usuario_id, calificacion, comentario, estado)
             VALUES (:pedido_id, :usuario_id, :calificacion, :comentario, 'pendiente')"
        );
        $guardarResena->execute([
            'pedido_id' => $pedidoId,
            'usuario_id' => $_SESSION['usuario_id'],
            'calificacion' => $calificacion,
            'comentario' => $comentario,
        ]);
    }

    $conexion->commit();
    header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_enviada');
    exit();
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    if ($e->getCode() === '23000') {
        header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_existente');
        exit();
    }
    error_log('Error al guardar reseña: ' . $e->getMessage());
    header('Location: ../vistas/ver_pedido.php?id=' . $pedidoId . '&resultado=resena_error');
    exit();
}
