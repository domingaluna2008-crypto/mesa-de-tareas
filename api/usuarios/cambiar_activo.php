<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('PATCH');
$administrador = soloAdministrador();
validarCsrf();
$datos = entradaJson();
$id = (int)($datos['id'] ?? 0);
$activo = !empty($datos['activo']) ? 1 : 0;

if ($id < 1) {
    errorApi('El usuario indicado no es válido.');
}
if ($id === (int)$administrador['id'] && $activo === 0) {
    errorApi('No puedes desactivar tu propia cuenta.');
}

try {
    $consulta = db()->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id');
    $consulta->execute(['activo' => $activo, 'id' => $id]);
    if ($consulta->rowCount() === 0) {
        errorApi('El usuario no existe o ya tenía ese estado.', 404);
    }
    responder(['ok' => true, 'mensaje' => $activo ? 'Usuario activado.' : 'Usuario desactivado.']);
} catch (PDOException $error) {
    errorApi('No fue posible cambiar el estado del usuario.', 500);
}
