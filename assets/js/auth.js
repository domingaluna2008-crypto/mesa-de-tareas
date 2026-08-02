/* global api, mensajeError */
const formularioLogin = document.getElementById('form-login');
const alertaLogin = document.getElementById('alerta-login');
const botonLogin = document.getElementById('boton-login');

formularioLogin.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  alertaLogin.classList.add('d-none');
  botonLogin.disabled = true;
  botonLogin.textContent = 'Verificando...';

  try {
    await api.post('auth/login.php', {
      correo: document.getElementById('correo').value.trim(),
      clave: document.getElementById('clave').value,
    });
    window.location.href = 'index.php';
  } catch (error) {
    alertaLogin.textContent = mensajeError(error, 'No fue posible iniciar sesión.');
    alertaLogin.classList.remove('d-none');
  } finally {
    botonLogin.disabled = false;
    botonLogin.textContent = 'Ingresar al sistema';
  }
});
