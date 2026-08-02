<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('POST');
$administrador = soloAdministrador();
validarCsrf();
$datos = entradaJson();

$id = (int)($datos['id'] ?? 0);
$nombre = texto($datos, 'nombre', 100);
$correo = filter_var(trim((string)($datos['correo'] ?? '')), FILTER_VALIDATE_EMAIL);
$rol = (string)($datos['rol'] ?? 'colaborador');
$clave = (string)($datos['clave'] ?? '');

if ($correo === false) {
    errorApi('Escribe un correo electrónico válido.');
}
if (!in_array($rol, ['admin', 'colaborador'], true)) {
    errorApi('El rol seleccionado no es válido.');
}
if ($id === 0 && mb_strlen($clave) < 8) {
    errorApi('La contraseña debe tener al menos 8 caracteres.');
}
if ($clave !== '' && mb_strlen($clave) < 8) {
    errorApi('La contraseña debe tener al menos 8 caracteres.');
}

try {
    if ($id > 0) {
        if ($id === (int)$administrador['id'] && $rol !== 'admin') {
            errorApi('No puedes quitarte tu propio rol de administrador.');
        }

        if ($clave !== '') {
            $consulta = db()->prepare(
                'UPDATE usuarios
                 SET nombre = :nombre, correo = :correo, rol = :rol, password_hash = :clave
                 WHERE id = :id'
            );
            $consulta->execute([
                'nombre' => $nombre,
                'correo' => $correo,
                'rol' => $rol,
                'clave' => password_hash($clave, PASSWORD_DEFAULT),
                'id' => $id,
            ]);
        } else {
            $consulta = db()->prepare(
                'UPDATE usuarios SET nombre = :nombre, correo = :correo, rol = :rol WHERE id = :id'
            );
            $consulta->execute(['nombre' => $nombre, 'correo' => $correo, 'rol' => $rol, 'id' => $id]);
        }
        if ($id === (int)$administrador['id']) {
            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['correo'] = $correo;
            $_SESSION['usuario']['rol'] = $rol;
        }
        responder(['ok' => true, 'mensaje' => 'Usuario actualizado correctamente.']);
    }

    $consulta = db()->prepare(
        'INSERT INTO usuarios (nombre, correo, password_hash, rol)
         VALUES (:nombre, :correo, :clave, :rol)'
    );
    $consulta->execute([
        'nombre' => $nombre,
        'correo' => $correo,
        'clave' => password_hash($clave, PASSWORD_DEFAULT),
        'rol' => $rol,
    ]);
    responder(['ok' => true, 'mensaje' => 'Usuario creado correctamente.'], 201);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        errorApi('Ya existe un usuario con ese correo.');
    }
    errorApi('No fue posible guardar el usuario.', 500);
}
