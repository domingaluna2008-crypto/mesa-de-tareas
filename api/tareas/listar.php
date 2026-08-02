<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('GET');
usuarioActual();

$condiciones = ['t.eliminada_en IS NULL'];
$parametros = [];

if (!empty($_GET['estado'])) {
    $condiciones[] = 't.id_estado = :estado';
    $parametros['estado'] = (int)$_GET['estado'];
}
if (!empty($_GET['prioridad']) && in_array($_GET['prioridad'], ['baja', 'media', 'alta'], true)) {
    $condiciones[] = 't.prioridad = :prioridad';
    $parametros['prioridad'] = $_GET['prioridad'];
}
if (!empty($_GET['responsable'])) {
    $condiciones[] = 't.id_asignado = :responsable';
    $parametros['responsable'] = (int)$_GET['responsable'];
}
if (!empty($_GET['buscar'])) {
    $condiciones[] = '(t.titulo LIKE :buscar OR t.descripcion LIKE :buscar OR asignado.nombre LIKE :buscar)';
    $parametros['buscar'] = '%' . trim((string)$_GET['buscar']) . '%';
}

try {
    $sql = "SELECT
                t.id, t.titulo, t.descripcion, t.id_estado, e.nombre AS estado,
                t.id_creador, creador.nombre AS creador,
                t.id_asignado, asignado.nombre AS responsable,
                t.prioridad, t.fecha_limite, t.creado_en, t.actualizado_en
            FROM tareas t
            INNER JOIN estados e ON e.id = t.id_estado
            INNER JOIN usuarios creador ON creador.id = t.id_creador
            LEFT JOIN usuarios asignado ON asignado.id = t.id_asignado
            WHERE " . implode(' AND ', $condiciones) . "
            ORDER BY e.orden, FIELD(t.prioridad, 'alta', 'media', 'baja'),
                     COALESCE(t.fecha_limite, '9999-12-31'), t.actualizado_en DESC";

    $consulta = db()->prepare($sql);
    $consulta->execute($parametros);
    responder(['ok' => true, 'tareas' => $consulta->fetchAll()]);
} catch (PDOException $error) {
    errorApi('No fue posible obtener las tareas.', 500);
}
