<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('POST');
$usuario = usuarioActual();
validarCsrf();
$datos = entradaJson();
$idTarea = (int)($datos['id_tarea'] ?? 0);
$contenido = texto($datos, 'contenido', 2000);

if ($idTarea < 1) {
    errorApi('La tarea indicada no es válida.');
}

try {
    $conexion = db();
    $conexion->beginTransaction();
    $existe = $conexion->prepare('SELECT id FROM tareas WHERE id = :id AND eliminada_en IS NULL');
    $existe->execute(['id' => $idTarea]);
    if (!$existe->fetch()) {
        $conexion->rollBack();
        errorApi('La tarea no existe.', 404);
    }

    $consulta = $conexion->prepare(
        'INSERT INTO comentarios (id_tarea, id_usuario, contenido)
         VALUES (:tarea, :usuario, :contenido)'
    );
    $consulta->execute([
        'tarea' => $idTarea,
        'usuario' => $usuario['id'],
        'contenido' => $contenido,
    ]);
    registrarBitacora($conexion, $idTarea, (int)$usuario['id'], 'Comentario agregado');
    $conexion->commit();
    responder(['ok' => true, 'mensaje' => 'Comentario agregado.'], 201);
} catch (PDOException $error) {
    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    errorApi('No fue posible agregar el comentario.', 500);
}
