<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('POST');
$usuario = soloAdministrador();
validarCsrf();
$datos = entradaJson();

$id = (int)($datos['id'] ?? 0);
$titulo = texto($datos, 'titulo', 150);
$descripcion = texto($datos, 'descripcion', 3000, false);
$prioridad = (string)($datos['prioridad'] ?? 'media');
$idAsignado = !empty($datos['id_asignado']) ? (int)$datos['id_asignado'] : null;
$fecha = !empty($datos['fecha_limite']) ? (string)$datos['fecha_limite'] : null;

if (!in_array($prioridad, ['baja', 'media', 'alta'], true)) {
    errorApi('La prioridad seleccionada no es válida.');
}
if ($fecha !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    errorApi('La fecha límite no es válida.');
}

try {
    $conexion = db();
    $conexion->beginTransaction();

    if ($id > 0) {
        $anterior = $conexion->prepare(
            'SELECT titulo, prioridad, id_asignado, fecha_limite
             FROM tareas WHERE id = :id AND eliminada_en IS NULL'
        );
        $anterior->execute(['id' => $id]);
        $tareaAnterior = $anterior->fetch();
        if (!$tareaAnterior) {
            $conexion->rollBack();
            errorApi('La tarea no existe.', 404);
        }

        $consulta = $conexion->prepare(
            'UPDATE tareas
             SET titulo = :titulo, descripcion = :descripcion, id_asignado = :asignado,
                 prioridad = :prioridad, fecha_limite = :fecha
             WHERE id = :id'
        );
        $consulta->execute([
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'asignado' => $idAsignado,
            'prioridad' => $prioridad,
            'fecha' => $fecha,
            'id' => $id,
        ]);
        registrarBitacora($conexion, $id, (int)$usuario['id'], 'Tarea editada');
        $conexion->commit();
        responder(['ok' => true, 'mensaje' => 'Tarea actualizada correctamente.']);
    }

    $consulta = $conexion->prepare(
        'INSERT INTO tareas
         (titulo, descripcion, id_estado, id_creador, id_asignado, prioridad, fecha_limite)
         VALUES (:titulo, :descripcion, 1, :creador, :asignado, :prioridad, :fecha)'
    );
    $consulta->execute([
        'titulo' => $titulo,
        'descripcion' => $descripcion,
        'creador' => $usuario['id'],
        'asignado' => $idAsignado,
        'prioridad' => $prioridad,
        'fecha' => $fecha,
    ]);
    $idTarea = (int)$conexion->lastInsertId();
    registrarBitacora($conexion, $idTarea, (int)$usuario['id'], 'Tarea creada', null, 'Pendiente');
    $conexion->commit();

    responder(['ok' => true, 'mensaje' => 'Tarea creada correctamente.', 'id' => $idTarea], 201);
} catch (PDOException $error) {
    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    errorApi('No fue posible guardar la tarea.', 500);
}
