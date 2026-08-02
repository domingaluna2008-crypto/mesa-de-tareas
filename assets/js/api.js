/* global axios */
const api = axios.create({
  baseURL: 'api/',
  headers: { 'Content-Type': 'application/json' },
  timeout: 15000,
});

let tokenCsrf = '';

function establecerCsrf(token) {
  tokenCsrf = token || '';
}

function mensajeError(error, respaldo = 'Ocurrió un error inesperado.') {
  if (!error.response) {
    return 'No se pudo conectar con el servidor. Comprueba Apache y vuelve a intentarlo.';
  }
  return error.response.data?.mensaje || respaldo;
}

api.interceptors.request.use((configuracion) => {
  const metodo = (configuracion.method || '').toLowerCase();
  if (tokenCsrf && ['post', 'put', 'patch', 'delete'].includes(metodo)) {
    configuracion.headers['X-CSRF-Token'] = tokenCsrf;
  }
  return configuracion;
});

api.interceptors.response.use(
  (respuesta) => respuesta,
  (error) => {
    if (error.response?.status === 401 && document.body.classList.contains('app-pagina')) {
      window.location.href = 'index.php';
    }
    return Promise.reject(error);
  },
);
