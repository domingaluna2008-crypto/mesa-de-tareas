<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('GET');
usuarioActual();
$idTarea = (int)($_GET['tarea'] ?? 0);

if ($idTarea < 1) {
    errorApi('La tarea indicada no es válida.');
}

try {
    $consulta = db()->prepare(
        'SELECT b.id, b.accion, b.valor_anterior, b.valor_nuevo, b.creado_en,
                u.nombre AS usuario
         FROM bitacora_tareas b
         INNER JOIN usuarios u ON u.id = b.id_usuario
         WHERE b.id_tarea = :tarea
         ORDER BY b.creado_en DESC, b.id DESC'
    );
    $consulta->execute(['tarea' => $idTarea]);
    responder(['ok' => true, 'bitacora' => $consulta->fetchAll()]);
} catch (PDOException $error) {
    errorApi('No fue posible obtener la bitácora.', 500);
}
