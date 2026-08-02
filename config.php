<?php
declare(strict_types=1);

// Archivo de compatibilidad con la primera versión.
require_once __DIR__ . '/api/config/db.php';

function conexion(): PDO
{
    return db();
}
