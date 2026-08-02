<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

requerirMetodo('GET');
$usuario = usuarioActual();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

responder(['ok' => true, 'usuario' => $usuario, 'csrf' => $_SESSION['csrf']]);
