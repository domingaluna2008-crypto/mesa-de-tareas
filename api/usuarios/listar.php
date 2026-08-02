<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('GET');
$usuarioActual = usuarioActual();

try {
    if ($usuarioActual['rol'] === 'admin') {
        $usuarios = db()->query(
            'SELECT id, nombre, correo, rol, activo, creado_en
             FROM usuarios
             ORDER BY activo DESC, nombre'
        )->fetchAll();
    } else {
        $usuarios = db()->query(
            'SELECT id, nombre, rol, activo
             FROM usuarios
             WHERE activo = 1
             ORDER BY nombre'
        )->fetchAll();
    }
    responder(['ok' => true, 'usuarios' => $usuarios]);
} catch (PDOException $error) {
    errorApi('No fue posible obtener los usuarios.', 500);
}
