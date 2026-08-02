<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$mensaje = '';
$correcto = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = conexion();
        $consulta = $pdo->prepare(
            'INSERT INTO usuarios (nombre, correo, password_hash, rol)
             VALUES (:nombre, :correo, :clave, :rol)
             ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), rol = VALUES(rol), activo = 1'
        );

        $cuentas = [
            ['Administrador', 'admin@empresa.com', 'Admin123*', 'admin'],
            ['Carlos Colaborador', 'colaborador@empresa.com', 'Colaborador123*', 'colaborador'],
        ];

        foreach ($cuentas as [$nombre, $correo, $clave, $rol]) {
            $consulta->execute([
                'nombre' => $nombre,
                'correo' => $correo,
                'clave' => password_hash($clave, PASSWORD_DEFAULT),
                'rol' => $rol,
            ]);
        }

        $admin = (int)$pdo->query("SELECT id FROM usuarios WHERE correo='admin@empresa.com'")->fetchColumn();
        $colaborador = (int)$pdo->query("SELECT id FROM usuarios WHERE correo='colaborador@empresa.com'")->fetchColumn();
        $cantidad = (int)$pdo->query('SELECT COUNT(*) FROM tareas')->fetchColumn();

        if ($cantidad === 0) {
            $tarea = $pdo->prepare(
                "INSERT INTO tareas (titulo, descripcion, id_creador, id_asignado, prioridad, fecha_limite)
                 VALUES ('Revisar documentación inicial',
                         'Confirmar que los documentos del proyecto estén completos.',
                         :admin, :colaborador, 'media', DATE_ADD(CURDATE(), INTERVAL 7 DAY))"
            );
            $tarea->execute(['admin' => $admin, 'colaborador' => $colaborador]);
        }

        $mensaje = 'Instalación completada correctamente.';
        $correcto = true;
    } catch (Throwable $error) {
        $mensaje = 'No se pudo instalar. Importa primero database/mesa_tareas.sql desde phpMyAdmin y revisa api/config/db.php.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Instalar Mesa de Tareas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/v2.css">
</head>
<body class="pagina-instalacion">
  <main class="tarjeta-instalacion">
    <span class="logo-icono"><i></i><i></i><i></i></span>
    <p class="etiqueta mt-4">CONFIGURACIÓN INICIAL</p>
    <h1>Preparar Mesa de Tareas</h1>
    <p>Después de importar <code>database/mesa_tareas.sql</code>, presiona el botón para crear las cuentas de prueba.</p>

    <?php if ($mensaje !== ''): ?>
      <div class="alert <?= $correcto ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($correcto): ?>
      <div class="credenciales">
        <strong>Administrador</strong><span>admin@empresa.com / Admin123*</span>
        <strong>Colaborador</strong><span>colaborador@empresa.com / Colaborador123*</span>
      </div>
      <a class="btn btn-primary w-100 mt-3" href="index.php">Ir al sistema</a>
    <?php else: ?>
      <form method="post"><button class="btn btn-primary w-100">Crear cuentas iniciales</button></form>
    <?php endif; ?>
    <small class="d-block mt-3 text-secondary">Cuando termines, elimina este archivo por seguridad.</small>
  </main>
</body>
</html>
