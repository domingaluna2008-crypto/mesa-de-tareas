<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('DELETE');
$usuario = soloAdministrador();
validarCsrf();
$datos = entradaJson();
$id = (int)($datos['id'] ?? 0);

if ($id < 1) {
    errorApi('La tarea indicada no es válida.');
}

try {
    $conexion = db();
    $conexion->beginTransaction();
    $consulta = $conexion->prepare(
        'UPDATE tareas SET eliminada_en = NOW() WHERE id = :id AND eliminada_en IS NULL'
    );
    $consulta->execute(['id' => $id]);
    if ($consulta->rowCount() === 0) {
        $conexion->rollBack();
        errorApi('La tarea no existe.', 404);
    }
    registrarBitacora($conexion, $id, (int)$usuario['id'], 'Tarea eliminada');
    $conexion->commit();
    responder(['ok' => true, 'mensaje' => 'Tarea eliminada correctamente.']);
} catch (PDOException $error) {
    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    errorApi('No fue posible eliminar la tarea.', 500);
}
