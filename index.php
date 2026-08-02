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
$usuario = $_SESSION['usuario'] ?? null;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mesa de Tareas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/v2.css">
</head>
<body class="<?= $usuario ? 'app-pagina' : '' ?>">
<?php if (!$usuario): ?>
  <main class="login-pagina">
    <section class="login-presentacion">
      <div class="marca">
        <span class="logo-icono"><i></i><i></i><i></i></span>
        <span><strong>Mesa</strong> de Tareas</span>
      </div>
      <div class="presentacion-texto">
        <span class="etiqueta">CONTROL DE TRABAJO</span>
        <h1>Organiza las tareas del equipo con claridad.</h1>
        <p>Asigna responsables, revisa el avance y mantén cada actividad bajo control.</p>
      </div>
      <div class="flujo">
        <span>1 <small>Pendiente</small></span>
        <span>2 <small>En progreso</small></span>
        <span>3 <small>En revisión</small></span>
        <span>4 <small>Finalizada</small></span>
      </div>
    </section>

    <section class="login-acceso">
      <form id="form-login" class="login-formulario">
        <div class="marca marca-movil">
          <span class="logo-icono"><i></i><i></i><i></i></span>
          <span><strong>Mesa</strong> de Tareas</span>
        </div>
        <span class="form-icono">MT</span>
        <h2>Bienvenido</h2>
        <p>Ingresa tus datos para continuar.</p>
        <div id="alerta-login" class="alert alert-danger d-none" role="alert"></div>
        <label for="correo" class="form-label">Correo electrónico</label>
        <input id="correo" class="form-control" type="email" autocomplete="email" required>
        <label for="clave" class="form-label mt-3">Contraseña</label>
        <input id="clave" class="form-control" type="password" autocomplete="current-password" required>
        <button id="boton-login" class="btn btn-primary w-100 mt-4">Ingresar al sistema</button>
        <a href="instalar.php" class="enlace-instalacion">¿Es la primera instalación?</a>
      </form>
    </section>
  </main>
<?php else: ?>
  <header class="barra-superior">
    <div class="marca">
      <span class="logo-icono"><i></i><i></i><i></i></span>
      <span><strong>Mesa</strong> de Tareas</span>
    </div>
    <div class="acciones-cabecera">
      <?php if ($usuario['rol'] === 'admin'): ?>
        <button id="abrir-usuarios" class="btn btn-sm btn-light" type="button">Usuarios</button>
      <?php endif; ?>
      <div class="usuario-menu">
        <span class="avatar" id="avatar">U</span>
        <span class="usuario-datos">
          <strong><?= htmlspecialchars($usuario['nombre']) ?></strong>
          <small><?= $usuario['rol'] === 'admin' ? 'Administrador' : 'Colaborador' ?></small>
        </span>
        <button id="salir" type="button">Salir</button>
      </div>
    </div>
  </header>

  <main class="contenido-app">
    <section class="encabezado-app">
      <div>
        <span class="etiqueta">INICIO / TABLERO</span>
        <h1>Mesa de trabajo</h1>
        <p>Consulta y actualiza las actividades del equipo.</p>
      </div>
      <?php if ($usuario['rol'] === 'admin'): ?>
        <button id="nueva-tarea" class="btn btn-primary" type="button">+ Nueva tarea</button>
      <?php endif; ?>
    </section>

    <section class="metricas">
      <article><span>Total de tareas</span><strong id="total">0</strong><small>Registradas</small></article>
      <article><span>En progreso</span><strong id="progreso">0</strong><small>En seguimiento</small></article>
      <article><span>Finalizadas</span><strong id="finalizadas">0</strong><small>Completadas</small></article>
    </section>

    <section class="filtros">
      <label class="buscar">
        <span>⌕</span>
        <input id="buscar" type="search" placeholder="Buscar tarea o responsable">
      </label>
      <select id="filtro-estado" class="form-select form-select-sm" aria-label="Filtrar por estado">
        <option value="">Todos los estados</option>
        <option value="1">Pendiente</option>
        <option value="2">En progreso</option>
        <option value="3">En revisión</option>
        <option value="4">Finalizada</option>
      </select>
      <select id="filtro-prioridad" class="form-select form-select-sm" aria-label="Filtrar por prioridad">
        <option value="">Todas las prioridades</option>
        <option value="alta">Alta</option>
        <option value="media">Media</option>
        <option value="baja">Baja</option>
      </select>
      <select id="filtro-responsable" class="form-select form-select-sm" aria-label="Filtrar por responsable">
        <option value="">Todos los responsables</option>
      </select>
      <button id="limpiar-filtros" class="btn btn-sm btn-light" type="button">Limpiar</button>
      <small id="resultados">0 tareas visibles</small>
    </section>

    <div id="alerta" class="alert d-none" role="alert"></div>

    <section class="tablero" aria-label="Tareas por estado">
      <?php foreach ([1 => 'Pendiente', 2 => 'En progreso', 3 => 'En revisión', 4 => 'Finalizada'] as $id => $nombre): ?>
        <article class="columna estado-<?= $id ?>" data-columna-estado="<?= $id ?>">
          <header>
            <span class="punto"></span>
            <h2><?= htmlspecialchars($nombre) ?></h2>
            <b id="conteo-<?= $id ?>">0</b>
          </header>
          <div class="lista-tareas" id="estado-<?= $id ?>"></div>
        </article>
      <?php endforeach; ?>
    </section>
  </main>

  <?php if ($usuario['rol'] === 'admin'): ?>
  <div class="modal fade" id="modal-tarea" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form id="form-tarea" class="modal-content">
        <div class="modal-header">
          <div><span class="etiqueta">REGISTRO</span><h2 class="modal-title" id="titulo-modal">Nueva tarea</h2></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="id-tarea">
          <label class="form-label" for="titulo">Título</label>
          <input class="form-control" id="titulo" maxlength="150" required>
          <label class="form-label mt-3" for="descripcion">Descripción</label>
          <textarea class="form-control" id="descripcion" rows="3" maxlength="3000"></textarea>
          <div class="row g-3 mt-0">
            <div class="col-md-6">
              <label class="form-label" for="prioridad">Prioridad</label>
              <select class="form-select" id="prioridad">
                <option value="baja">Baja</option>
                <option value="media" selected>Media</option>
                <option value="alta">Alta</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="asignado">Responsable</label>
              <select class="form-select" id="asignado"><option value="">Sin asignar</option></select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="fecha">Fecha límite</label>
              <input class="form-control" id="fecha" type="date">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button id="guardar" class="btn btn-primary">Guardar tarea</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="modal-usuarios" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div><span class="etiqueta">ADMINISTRACIÓN</span><h2 class="modal-title">Usuarios</h2></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="m-0 text-secondary">Crea cuentas y controla quién puede ingresar.</p>
            <button id="nuevo-usuario" class="btn btn-primary btn-sm" type="button">+ Nuevo usuario</button>
          </div>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
              <tbody id="tabla-usuarios"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modal-usuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form id="form-usuario" class="modal-content">
        <div class="modal-header">
          <div><span class="etiqueta">CUENTA</span><h2 class="modal-title" id="titulo-modal-usuario">Nuevo usuario</h2></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="id-usuario">
          <label class="form-label" for="nombre-usuario">Nombre</label>
          <input class="form-control" id="nombre-usuario" maxlength="100" required>
          <label class="form-label mt-3" for="correo-usuario">Correo</label>
          <input class="form-control" id="correo-usuario" type="email" maxlength="150" required>
          <label class="form-label mt-3" for="rol-usuario">Rol</label>
          <select class="form-select" id="rol-usuario">
            <option value="colaborador">Colaborador</option>
            <option value="admin">Administrador</option>
          </select>
          <label class="form-label mt-3" for="clave-usuario">Contraseña</label>
          <input class="form-control" id="clave-usuario" type="password" minlength="8">
          <small id="ayuda-clave" class="text-secondary">Mínimo 8 caracteres.</small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-primary" id="guardar-usuario">Guardar usuario</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="modal fade" id="modal-detalle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div><span class="etiqueta">SEGUIMIENTO</span><h2 class="modal-title" id="detalle-titulo">Detalle de tarea</h2></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p id="detalle-descripcion" class="detalle-descripcion"></p>
          <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#panel-comentarios" type="button">Comentarios</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#panel-bitacora" type="button">Bitácora</button></li>
          </ul>
          <div class="tab-content pt-3">
            <section class="tab-pane fade show active" id="panel-comentarios">
              <div id="lista-comentarios" class="lista-seguimiento"></div>
              <form id="form-comentario" class="comentario-form">
                <input type="hidden" id="comentario-tarea">
                <textarea id="comentario-contenido" class="form-control" rows="2" maxlength="2000" placeholder="Escribe una nota de seguimiento..." required></textarea>
                <button class="btn btn-primary btn-sm">Agregar comentario</button>
              </form>
            </section>
            <section class="tab-pane fade" id="panel-bitacora">
              <div id="lista-bitacora" class="lista-seguimiento"></div>
            </section>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>window.usuarioInicial = <?= json_encode($usuario, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios@1.7.9/dist/axios.min.js"></script>
<script src="assets/js/api.js"></script>
<?php if ($usuario): ?>
  <script src="assets/js/tablero.js"></script>
<?php else: ?>
  <script src="assets/js/auth.js"></script>
<?php endif; ?>
</body>
</html>
