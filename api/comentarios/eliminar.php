<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('DELETE');
$usuario = usuarioActual();
validarCsrf();
$datos = entradaJson();
$id = (int)($datos['id'] ?? 0);

try {
    $consulta = db()->prepare('SELECT id_tarea, id_usuario FROM comentarios WHERE id = :id');
    $consulta->execute(['id' => $id]);
    $comentario = $consulta->fetch();
    if (!$comentario) {
        errorApi('El comentario no existe.', 404);
    }
    if ($usuario['rol'] !== 'admin' && (int)$comentario['id_usuario'] !== (int)$usuario['id']) {
        errorApi('No puedes eliminar comentarios de otro usuario.', 403);
    }

    $conexion = db();
    $conexion->beginTransaction();
    $eliminar = $conexion->prepare('DELETE FROM comentarios WHERE id = :id');
    $eliminar->execute(['id' => $id]);
    registrarBitacora(
        $conexion,
        (int)$comentario['id_tarea'],
        (int)$usuario['id'],
        'Comentario eliminado'
    );
    $conexion->commit();
    responder(['ok' => true, 'mensaje' => 'Comentario eliminado.']);
} catch (PDOException $error) {
    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    errorApi('No fue posible eliminar el comentario.', 500);
}
