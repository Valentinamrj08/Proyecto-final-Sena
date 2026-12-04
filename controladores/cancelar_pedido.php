<?php
/**
 * Permite al cliente autenticado cancelar un pedido propio mientras siga pendiente.
 * Actualiza el estado y deja constancia en el historial dentro de una transacción.
 */
require_once __DIR__ . '/../configuraciones/auth.php';
exigirRol('cliente', '../vistas/');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/mis_pedidos.php');
    exit();
}

if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../vistas/mis_pedidos.php?resultado=sesion');
    exit();
}

$pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
if ($pedidoId === false || $pedidoId < 1) {
    header('Location: ../vistas/mis_pedidos.php?resultado=cancelacion_error');
    exit();
}

require_once __DIR__ . '/../configuraciones/conexion.php';

try {
    $conexion->beginTransaction();
    // Solo cancela si el pedido pertenece al cliente actual y aún está pendiente
    $cancelar = $conexion->prepare(
        "UPDATE pedidos
         SET estado = 'cancelado'
         WHERE id = :id AND usuario_id = :usuario_id AND estado = 'pendiente'"
    );
    $cancelar->execute([
        'id' => $pedidoId,
        'usuario_id' => $_SESSION['usuario_id'],
    ]);

    $resultado = $cancelar->rowCount() === 1 ? 'cancelado' : 'cancelacion_error';
    if ($resultado === 'cancelado') {
        $registrarEstado = $conexion->prepare(
            'INSERT INTO historial_pedido (pedido_id, estado, usuario_id)
             VALUES (:pedido_id, :estado, :usuario_id)'
        );
        $registrarEstado->execute([
            'pedido_id' => $pedidoId,
            'estado' => 'cancelado',
            'usuario_id' => $_SESSION['usuario_id'],
        ]);
    }
    $conexion->commit();
    header('Location: ../vistas/mis_pedidos.php?resultado=' . $resultado);
    exit();
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('Error al cancelar pedido: ' . $e->getMessage());
    header('Location: ../vistas/mis_pedidos.php?resultado=error');
    exit();
}
