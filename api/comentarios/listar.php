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
        'SELECT c.id, c.id_tarea, c.id_usuario, c.contenido, c.creado_en, u.nombre AS usuario
         FROM comentarios c
         INNER JOIN usuarios u ON u.id = c.id_usuario
         WHERE c.id_tarea = :tarea
         ORDER BY c.creado_en ASC'
    );
    $consulta->execute(['tarea' => $idTarea]);
    responder(['ok' => true, 'comentarios' => $consulta->fetchAll()]);
} catch (PDOException $error) {
    errorApi('No fue posible obtener los comentarios.', 500);
}
