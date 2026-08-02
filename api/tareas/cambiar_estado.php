<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('PATCH');
$usuario = usuarioActual();
validarCsrf();
$datos = entradaJson();
$id = (int)($datos['id'] ?? 0);
$idEstado = (int)($datos['id_estado'] ?? 0);

if ($id < 1 || !in_array($idEstado, [1, 2, 3, 4], true)) {
    errorApi('La tarea o el estado no son válidos.');
}

try {
    $conexion = db();
    $consulta = $conexion->prepare(
        'SELECT t.id_estado, t.id_asignado, e.nombre AS estado_anterior
         FROM tareas t
         INNER JOIN estados e ON e.id = t.id_estado
         WHERE t.id = :id AND t.eliminada_en IS NULL'
    );
    $consulta->execute(['id' => $id]);
    $tarea = $consulta->fetch();

    if (!$tarea) {
        errorApi('La tarea no existe.', 404);
    }
    if ($usuario['rol'] !== 'admin' && (int)$tarea['id_asignado'] !== (int)$usuario['id']) {
        errorApi('Solo puedes actualizar tareas asignadas a ti.', 403);
    }

    $estado = $conexion->prepare('SELECT nombre FROM estados WHERE id = :id');
    $estado->execute(['id' => $idEstado]);
    $nombreEstado = $estado->fetchColumn();
    if ($nombreEstado === false) {
        errorApi('El estado seleccionado no existe.');
    }
    if ((int)$tarea['id_estado'] === $idEstado) {
        responder(['ok' => true, 'mensaje' => 'La tarea ya estaba en ese estado.']);
    }

    $conexion->beginTransaction();
    $actualizar = $conexion->prepare('UPDATE tareas SET id_estado = :estado WHERE id = :id');
    $actualizar->execute(['estado' => $idEstado, 'id' => $id]);
    registrarBitacora(
        $conexion,
        $id,
        (int)$usuario['id'],
        'Cambio de estado',
        $tarea['estado_anterior'],
        (string)$nombreEstado
    );
    $conexion->commit();

    responder(['ok' => true, 'mensaje' => 'Estado actualizado correctamente.']);
} catch (PDOException $error) {
    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    errorApi('No fue posible cambiar el estado.', 500);
}
