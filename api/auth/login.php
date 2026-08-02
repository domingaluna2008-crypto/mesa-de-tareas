<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('POST');
$datos = entradaJson();
$correo = filter_var(trim((string)($datos['correo'] ?? '')), FILTER_VALIDATE_EMAIL);
$clave = (string)($datos['clave'] ?? '');

if ($correo === false || $clave === '') {
    errorApi('Escribe un correo y una contraseña válidos.');
}

try {
    $consulta = db()->prepare(
        'SELECT id, nombre, correo, password_hash, rol
         FROM usuarios
         WHERE correo = :correo AND activo = 1
         LIMIT 1'
    );
    $consulta->execute(['correo' => $correo]);
    $usuario = $consulta->fetch();

    if (!$usuario || !password_verify($clave, $usuario['password_hash'])) {
        errorApi('El correo o la contraseña son incorrectos.', 401);
    }

    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int)$usuario['id'],
        'nombre' => $usuario['nombre'],
        'correo' => $usuario['correo'],
        'rol' => $usuario['rol'],
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(24));

    responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
} catch (PDOException $error) {
    errorApi('No fue posible iniciar sesión. Revisa la conexión con MySQL.', 500);
}
