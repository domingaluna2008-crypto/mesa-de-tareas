<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/db.php';

function responder(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function errorApi(string $mensaje, int $codigo = 400): never
{
    responder(['ok' => false, 'mensaje' => $mensaje], $codigo);
}

function requerirMetodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        errorApi('Método no permitido.', 405);
    }
}

function entradaJson(): array
{
    $contenido = file_get_contents('php://input');
    $datos = json_decode($contenido !== false && $contenido !== '' ? $contenido : '{}', true);
    if (!is_array($datos)) {
        errorApi('Los datos enviados no son válidos.');
    }
    return $datos;
}

function usuarioActual(): array
{
    if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        errorApi('Debes iniciar sesión.', 401);
    }

    try {
        $consulta = db()->prepare(
            'SELECT id, nombre, correo, rol FROM usuarios WHERE id = :id AND activo = 1 LIMIT 1'
        );
        $consulta->execute(['id' => (int)$_SESSION['usuario']['id']]);
        $usuario = $consulta->fetch();
        if (!$usuario) {
            $_SESSION = [];
            session_destroy();
            errorApi('Tu cuenta está inactiva o la sesión ya no es válida.', 401);
        }
        $_SESSION['usuario'] = [
            'id' => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'correo' => $usuario['correo'],
            'rol' => $usuario['rol'],
        ];
        return $_SESSION['usuario'];
    } catch (PDOException $error) {
        errorApi('No fue posible verificar la sesión.', 500);
    }
}

function soloAdministrador(): array
{
    $usuario = usuarioActual();
    if (($usuario['rol'] ?? '') !== 'admin') {
        errorApi('No tienes permiso para realizar esta acción.', 403);
    }
    return $usuario;
}

function validarCsrf(): void
{
    $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $guardado = $_SESSION['csrf'] ?? '';
    if ($enviado === '' || $guardado === '' || !hash_equals($guardado, $enviado)) {
        errorApi('La sesión del formulario venció. Actualiza la página.', 419);
    }
}

function texto(array $datos, string $campo, int $maximo, bool $obligatorio = true): ?string
{
    $valor = trim((string)($datos[$campo] ?? ''));
    if ($obligatorio && $valor === '') {
        errorApi("El campo {$campo} es obligatorio.");
    }
    if (mb_strlen($valor) > $maximo) {
        errorApi("El campo {$campo} es demasiado largo.");
    }
    return $valor === '' ? null : $valor;
}

function registrarBitacora(
    PDO $conexion,
    int $idTarea,
    int $idUsuario,
    string $accion,
    ?string $anterior = null,
    ?string $nuevo = null
): void {
    $consulta = $conexion->prepare(
        'INSERT INTO bitacora_tareas
         (id_tarea, id_usuario, accion, valor_anterior, valor_nuevo)
         VALUES (:tarea, :usuario, :accion, :anterior, :nuevo)'
    );
    $consulta->execute([
        'tarea' => $idTarea,
        'usuario' => $idUsuario,
        'accion' => $accion,
        'anterior' => $anterior,
        'nuevo' => $nuevo,
    ]);
}
