/* global api, bootstrap, establecerCsrf, mensajeError */
const usuarioActual = window.usuarioInicial;
const esAdministrador = usuarioActual.rol === 'admin';
const nombresEstados = { 1: 'Pendiente', 2: 'En progreso', 3: 'En revisión', 4: 'Finalizada' };

let tareas = [];
let usuarios = [];
let tareaDetalle = null;
let tareaArrastrada = null;

const modalTarea = esAdministrador ? new bootstrap.Modal(document.getElementById('modal-tarea')) : null;
const modalUsuarios = esAdministrador ? new bootstrap.Modal(document.getElementById('modal-usuarios')) : null;
const modalUsuario = esAdministrador ? new bootstrap.Modal(document.getElementById('modal-usuario')) : null;
const modalDetalle = new bootstrap.Modal(document.getElementById('modal-detalle'));

function escapar(valor) {
  return String(valor ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function iniciales(nombre) {
  return String(nombre || 'Sin asignar').split(' ').filter(Boolean).slice(0, 2)
    .map((parte) => parte[0].toUpperCase()).join('');
}

function fechaCorta(fecha) {
  if (!fecha) return 'Sin fecha';
  const [anio, mes, dia] = fecha.split('-').map(Number);
  return new Intl.DateTimeFormat('es-HN', { day: 'numeric', month: 'short', year: 'numeric' })
    .format(new Date(anio, mes - 1, dia));
}

function fechaHora(fecha) {
  if (!fecha) return '';
  return new Intl.DateTimeFormat('es-HN', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(new Date(String(fecha).replace(' ', 'T')));
}

function avisar(mensaje, tipo = 'success') {
  const alerta = document.getElementById('alerta');
  alerta.textContent = mensaje;
  alerta.className = `alert alert-${tipo}`;
  window.setTimeout(() => alerta.classList.add('d-none'), 4000);
}

function puedeCambiarEstado(tarea) {
  return esAdministrador || Number(tarea.id_asignado) === Number(usuarioActual.id);
}

function filtrosActuales() {
  return {
    buscar: document.getElementById('buscar').value.trim().toLowerCase(),
    estado: document.getElementById('filtro-estado').value,
    prioridad: document.getElementById('filtro-prioridad').value,
    responsable: document.getElementById('filtro-responsable').value,
  };
}

function coincideFiltros(tarea) {
  const filtros = filtrosActuales();
  const texto = `${tarea.titulo} ${tarea.descripcion || ''} ${tarea.responsable || ''}`.toLowerCase();
  return (!filtros.buscar || texto.includes(filtros.buscar))
    && (!filtros.estado || Number(tarea.id_estado) === Number(filtros.estado))
    && (!filtros.prioridad || tarea.prioridad === filtros.prioridad)
    && (!filtros.responsable || Number(tarea.id_asignado) === Number(filtros.responsable));
}

function tarjetaTarea(tarea) {
  const responsable = tarea.responsable || 'Sin asignar';
  const cambiar = puedeCambiarEstado(tarea);
  const opciones = Object.entries(nombresEstados)
    .map(([id, nombre]) => `<option value="${id}" ${Number(tarea.id_estado) === Number(id) ? 'selected' : ''}>${nombre}</option>`)
    .join('');

  return `
    <article class="tarea" data-tarea="${Number(tarea.id)}" draggable="${cambiar}">
      <div class="tarea-arriba">
        <span class="prioridad ${escapar(tarea.prioridad)}">${escapar(tarea.prioridad)}</span>
        <span class="tarea-id">#${String(tarea.id).padStart(3, '0')}</span>
      </div>
      <h3>${escapar(tarea.titulo)}</h3>
      <p>${escapar(tarea.descripcion || 'Sin descripción.')}</p>
      <div class="responsable"><span>${escapar(iniciales(responsable))}</span>${escapar(responsable)}</div>
      <div class="tarea-pie">
        <small>Fecha: ${escapar(fechaCorta(tarea.fecha_limite))}</small>
        <select data-estado data-id="${Number(tarea.id)}" aria-label="Cambiar estado" ${cambiar ? '' : 'disabled'}>${opciones}</select>
      </div>
      <div class="tarea-acciones">
        <button type="button" data-detalle="${Number(tarea.id)}">Detalles</button>
        ${esAdministrador ? `<button type="button" data-editar="${Number(tarea.id)}">Editar</button><button type="button" class="eliminar" data-eliminar="${Number(tarea.id)}">Eliminar</button>` : ''}
      </div>
    </article>`;
}

function renderizar() {
  const visibles = tareas.filter(coincideFiltros);

  Object.keys(nombresEstados).forEach((idEstado) => {
    const grupo = visibles.filter((tarea) => Number(tarea.id_estado) === Number(idEstado));
    document.getElementById(`estado-${idEstado}`).innerHTML = grupo.length
      ? grupo.map(tarjetaTarea).join('')
      : '<div class="vacio">No hay tareas en esta columna.</div>';
    document.getElementById(`conteo-${idEstado}`).textContent = grupo.length;
  });

  document.getElementById('total').textContent = tareas.length;
  document.getElementById('progreso').textContent = tareas.filter((t) => Number(t.id_estado) === 2).length;
  document.getElementById('finalizadas').textContent = tareas.filter((t) => Number(t.id_estado) === 4).length;
  document.getElementById('resultados').textContent = `${visibles.length} tareas visibles`;

  document.querySelectorAll('[data-estado]').forEach((selector) => {
    selector.addEventListener('change', cambiarEstado);
  });
  document.querySelectorAll('[data-detalle]').forEach((boton) => {
    boton.addEventListener('click', () => abrirDetalle(Number(boton.dataset.detalle)));
  });
  document.querySelectorAll('[data-editar]').forEach((boton) => {
    boton.addEventListener('click', () => editarTarea(Number(boton.dataset.editar)));
  });
  document.querySelectorAll('[data-eliminar]').forEach((boton) => {
    boton.addEventListener('click', () => eliminarTarea(Number(boton.dataset.eliminar)));
  });
  document.querySelectorAll('[data-tarea][draggable="true"]').forEach((tarjeta) => {
    tarjeta.addEventListener('dragstart', () => {
      tareaArrastrada = Number(tarjeta.dataset.tarea);
      tarjeta.classList.add('arrastrando');
    });
    tarjeta.addEventListener('dragend', () => {
      tareaArrastrada = null;
      tarjeta.classList.remove('arrastrando');
    });
  });
}

async function cargarTareas() {
  const respuesta = await api.get('tareas/listar.php');
  tareas = respuesta.data.tareas;
  renderizar();
}

function llenarSelectoresUsuarios() {
  const activos = usuarios.filter((usuario) => Number(usuario.activo) === 1);
  const opciones = activos.map((usuario) =>
    `<option value="${Number(usuario.id)}">${escapar(usuario.nombre)}</option>`).join('');

  document.getElementById('filtro-responsable').innerHTML =
    `<option value="">Todos los responsables</option>${opciones}`;
  if (esAdministrador) {
    document.getElementById('asignado').innerHTML =
      `<option value="">Sin asignar</option>${opciones}`;
  }
}

async function iniciar() {
  try {
    const sesion = await api.get('auth/sesion.php');
    establecerCsrf(sesion.data.csrf);
    document.getElementById('avatar').textContent = iniciales(usuarioActual.nombre);

    const [respuestaUsuarios, respuestaTareas] = await Promise.all([
      api.get('usuarios/listar.php'),
      api.get('tareas/listar.php'),
    ]);
    usuarios = respuestaUsuarios.data.usuarios;
    tareas = respuestaTareas.data.tareas;
    llenarSelectoresUsuarios();
    renderizar();
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible cargar el tablero.'), 'danger');
  }
}

async function cambiarEstado(evento) {
  const selector = evento.currentTarget;
  await actualizarEstado(Number(selector.dataset.id), Number(selector.value));
}

async function actualizarEstado(id, idEstado) {
  try {
    await api.patch('tareas/cambiar_estado.php', { id, id_estado: idEstado });
    await cargarTareas();
    avisar('Estado actualizado correctamente.');
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible cambiar el estado.'), 'danger');
    await cargarTareas();
  }
}

if (esAdministrador) {
  document.getElementById('nueva-tarea').addEventListener('click', () => {
    document.getElementById('form-tarea').reset();
    document.getElementById('id-tarea').value = '';
    document.getElementById('titulo-modal').textContent = 'Nueva tarea';
    modalTarea.show();
  });

  document.getElementById('form-tarea').addEventListener('submit', async (evento) => {
    evento.preventDefault();
    const boton = document.getElementById('guardar');
    boton.disabled = true;
    try {
      const respuesta = await api.post('tareas/guardar.php', {
        id: Number(document.getElementById('id-tarea').value || 0),
        titulo: document.getElementById('titulo').value.trim(),
        descripcion: document.getElementById('descripcion').value.trim(),
        prioridad: document.getElementById('prioridad').value,
        id_asignado: document.getElementById('asignado').value || null,
        fecha_limite: document.getElementById('fecha').value || null,
      });
      modalTarea.hide();
      await cargarTareas();
      avisar(respuesta.data.mensaje);
    } catch (error) {
      avisar(mensajeError(error, 'No fue posible guardar la tarea.'), 'danger');
    } finally {
      boton.disabled = false;
    }
  });
}

function editarTarea(id) {
  const tarea = tareas.find((item) => Number(item.id) === id);
  if (!tarea || !esAdministrador) return;
  document.getElementById('id-tarea').value = tarea.id;
  document.getElementById('titulo').value = tarea.titulo;
  document.getElementById('descripcion').value = tarea.descripcion || '';
  document.getElementById('prioridad').value = tarea.prioridad;
  document.getElementById('asignado').value = tarea.id_asignado || '';
  document.getElementById('fecha').value = tarea.fecha_limite || '';
  document.getElementById('titulo-modal').textContent = 'Editar tarea';
  modalTarea.show();
}

async function eliminarTarea(id) {
  const tarea = tareas.find((item) => Number(item.id) === id);
  if (!tarea || !window.confirm(`¿Deseas eliminar la tarea "${tarea.titulo}"?`)) return;
  try {
    const respuesta = await api.delete('tareas/eliminar.php', { data: { id } });
    await cargarTareas();
    avisar(respuesta.data.mensaje);
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible eliminar la tarea.'), 'danger');
  }
}

async function abrirDetalle(id) {
  tareaDetalle = tareas.find((item) => Number(item.id) === id);
  if (!tareaDetalle) return;
  document.getElementById('detalle-titulo').textContent = tareaDetalle.titulo;
  document.getElementById('detalle-descripcion').textContent = tareaDetalle.descripcion || 'Sin descripción.';
  document.getElementById('comentario-tarea').value = tareaDetalle.id;
  modalDetalle.show();
  await cargarSeguimiento();
}

async function cargarSeguimiento() {
  if (!tareaDetalle) return;
  try {
    const [respuestaComentarios, respuestaBitacora] = await Promise.all([
      api.get('comentarios/listar.php', { params: { tarea: tareaDetalle.id } }),
      api.get('bitacora/listar.php', { params: { tarea: tareaDetalle.id } }),
    ]);

    const comentarios = respuestaComentarios.data.comentarios;
    document.getElementById('lista-comentarios').innerHTML = comentarios.length
      ? comentarios.map((comentario) => {
        const puedeEliminar = esAdministrador || Number(comentario.id_usuario) === Number(usuarioActual.id);
        return `<article class="seguimiento-item">
          <div><strong>${escapar(comentario.usuario)}</strong><small>${escapar(fechaHora(comentario.creado_en))}</small></div>
          <p>${escapar(comentario.contenido)}</p>
          ${puedeEliminar ? `<button type="button" data-eliminar-comentario="${Number(comentario.id)}">Eliminar</button>` : ''}
        </article>`;
      }).join('')
      : '<div class="vacio">Todavía no hay comentarios.</div>';

    const bitacora = respuestaBitacora.data.bitacora;
    document.getElementById('lista-bitacora').innerHTML = bitacora.length
      ? bitacora.map((registro) => `<article class="seguimiento-item bitacora-item">
          <div><strong>${escapar(registro.accion)}</strong><small>${escapar(fechaHora(registro.creado_en))}</small></div>
          <p>${escapar(registro.usuario)}${registro.valor_anterior || registro.valor_nuevo ? `: ${escapar(registro.valor_anterior || '—')} → ${escapar(registro.valor_nuevo || '—')}` : ''}</p>
        </article>`).join('')
      : '<div class="vacio">Todavía no hay movimientos registrados.</div>';

    document.querySelectorAll('[data-eliminar-comentario]').forEach((boton) => {
      boton.addEventListener('click', () => eliminarComentario(Number(boton.dataset.eliminarComentario)));
    });
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible cargar el seguimiento.'), 'danger');
  }
}

document.getElementById('form-comentario').addEventListener('submit', async (evento) => {
  evento.preventDefault();
  const contenido = document.getElementById('comentario-contenido');
  try {
    await api.post('comentarios/crear.php', {
      id_tarea: Number(document.getElementById('comentario-tarea').value),
      contenido: contenido.value.trim(),
    });
    contenido.value = '';
    await cargarSeguimiento();
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible agregar el comentario.'), 'danger');
  }
});

async function eliminarComentario(id) {
  if (!window.confirm('¿Deseas eliminar este comentario?')) return;
  try {
    await api.delete('comentarios/eliminar.php', { data: { id } });
    await cargarSeguimiento();
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible eliminar el comentario.'), 'danger');
  }
}

if (esAdministrador) {
  document.getElementById('abrir-usuarios').addEventListener('click', async () => {
    await cargarUsuarios();
    modalUsuarios.show();
  });

  document.getElementById('nuevo-usuario').addEventListener('click', () => {
    document.getElementById('form-usuario').reset();
    document.getElementById('id-usuario').value = '';
    document.getElementById('titulo-modal-usuario').textContent = 'Nuevo usuario';
    document.getElementById('ayuda-clave').textContent = 'Mínimo 8 caracteres.';
    modalUsuarios.hide();
    document.getElementById('modal-usuarios').addEventListener('hidden.bs.modal', () => modalUsuario.show(), { once: true });
  });

  document.getElementById('form-usuario').addEventListener('submit', async (evento) => {
    evento.preventDefault();
    try {
      const respuesta = await api.post('usuarios/guardar.php', {
        id: Number(document.getElementById('id-usuario').value || 0),
        nombre: document.getElementById('nombre-usuario').value.trim(),
        correo: document.getElementById('correo-usuario').value.trim(),
        rol: document.getElementById('rol-usuario').value,
        clave: document.getElementById('clave-usuario').value,
      });
      modalUsuario.hide();
      await cargarUsuarios();
      llenarSelectoresUsuarios();
      avisar(respuesta.data.mensaje);
    } catch (error) {
      avisar(mensajeError(error, 'No fue posible guardar el usuario.'), 'danger');
    }
  });
}

async function cargarUsuarios() {
  const respuesta = await api.get('usuarios/listar.php');
  usuarios = respuesta.data.usuarios;
  llenarSelectoresUsuarios();
  if (!esAdministrador) return;

  document.getElementById('tabla-usuarios').innerHTML = usuarios.map((usuario) => `
    <tr>
      <td><strong>${escapar(usuario.nombre)}</strong></td>
      <td>${escapar(usuario.correo)}</td>
      <td>${usuario.rol === 'admin' ? 'Administrador' : 'Colaborador'}</td>
      <td><span class="estado-usuario ${Number(usuario.activo) === 1 ? 'activo' : 'inactivo'}">${Number(usuario.activo) === 1 ? 'Activo' : 'Inactivo'}</span></td>
      <td class="acciones-tabla">
        <button class="btn btn-sm btn-light" type="button" data-editar-usuario="${Number(usuario.id)}">Editar</button>
        <button class="btn btn-sm btn-light" type="button" data-activo-usuario="${Number(usuario.id)}" data-nuevo-activo="${Number(usuario.activo) === 1 ? 0 : 1}">${Number(usuario.activo) === 1 ? 'Desactivar' : 'Activar'}</button>
      </td>
    </tr>`).join('');

  document.querySelectorAll('[data-editar-usuario]').forEach((boton) => {
    boton.addEventListener('click', () => editarUsuario(Number(boton.dataset.editarUsuario)));
  });
  document.querySelectorAll('[data-activo-usuario]').forEach((boton) => {
    boton.addEventListener('click', () => cambiarActivoUsuario(
      Number(boton.dataset.activoUsuario),
      Number(boton.dataset.nuevoActivo),
    ));
  });
}

function editarUsuario(id) {
  const usuario = usuarios.find((item) => Number(item.id) === id);
  if (!usuario) return;
  document.getElementById('id-usuario').value = usuario.id;
  document.getElementById('nombre-usuario').value = usuario.nombre;
  document.getElementById('correo-usuario').value = usuario.correo;
  document.getElementById('rol-usuario').value = usuario.rol;
  document.getElementById('clave-usuario').value = '';
  document.getElementById('titulo-modal-usuario').textContent = 'Editar usuario';
  document.getElementById('ayuda-clave').textContent = 'Déjala vacía para conservar la contraseña actual.';
  modalUsuarios.hide();
  document.getElementById('modal-usuarios').addEventListener('hidden.bs.modal', () => modalUsuario.show(), { once: true });
}

async function cambiarActivoUsuario(id, activo) {
  try {
    const respuesta = await api.patch('usuarios/cambiar_activo.php', { id, activo });
    await cargarUsuarios();
    avisar(respuesta.data.mensaje);
  } catch (error) {
    avisar(mensajeError(error, 'No fue posible cambiar el estado del usuario.'), 'danger');
  }
}

['buscar', 'filtro-estado', 'filtro-prioridad', 'filtro-responsable'].forEach((id) => {
  document.getElementById(id).addEventListener(id === 'buscar' ? 'input' : 'change', renderizar);
});

document.getElementById('limpiar-filtros').addEventListener('click', () => {
  document.getElementById('buscar').value = '';
  document.getElementById('filtro-estado').value = '';
  document.getElementById('filtro-prioridad').value = '';
  document.getElementById('filtro-responsable').value = '';
  renderizar();
});

document.querySelectorAll('[data-columna-estado]').forEach((columna) => {
  columna.addEventListener('dragover', (evento) => {
    if (tareaArrastrada !== null) {
      evento.preventDefault();
      columna.classList.add('destino-arrastre');
    }
  });
  columna.addEventListener('dragleave', () => columna.classList.remove('destino-arrastre'));
  columna.addEventListener('drop', async (evento) => {
    evento.preventDefault();
    columna.classList.remove('destino-arrastre');
    if (tareaArrastrada !== null) {
      await actualizarEstado(tareaArrastrada, Number(columna.dataset.columnaEstado));
    }
  });
});

document.getElementById('salir').addEventListener('click', async () => {
  try {
    await api.post('auth/logout.php');
  } finally {
    window.location.href = 'index.php';
  }
});

iniciar();
