<?php
declare(strict_types=1);

function db(): PDO
{
    static $conexion = null;

    if ($conexion instanceof PDO) {
        return $conexion;
    }

    $servidor = 'localhost';
    $baseDatos = 'mesa_tareas';
    $usuario = 'root';
    $contrasena = '';

    $conexion = new PDO(
        "mysql:host={$servidor};dbname={$baseDatos};charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $conexion;
}
