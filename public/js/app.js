/**
 * POLIBUS — interacciones del cliente.
 * Sustituye a Script.js / Scriptd.js / Scripts.js (validaciones dispersas
 * e inconsistentes). Aquí: validación de formularios con feedback visual
 * inline + SweetAlert2 solo para confirmaciones, y el flujo de reserva de
 * asientos con estado de carga real (antes no existía ningún indicador
 * mientras la petición fetch() estaba en curso).
 */

function markInvalid(input, message) {
  input.classList.add('is-invalid');
  let hint = input.parentElement.querySelector('.field-error');
  if (!hint) {
    hint = document.createElement('p');
    hint.className = 'field-error';
    input.parentElement.appendChild(hint);
  }
  hint.textContent = message;
}

function clearInvalid(input) {
  input.classList.remove('is-invalid');
  const hint = input.parentElement.querySelector('.field-error');
  if (hint) hint.remove();
}

function validateRegistro(form) {
  let ok = true;
  const usuario = form.querySelector('#usuario');
  const pass = form.querySelector('#contrasena');
  const confirmar = form.querySelector('#confirmar');

  [usuario, pass, confirmar].forEach(clearInvalid);

  if (usuario.value.trim().length < 3) {
    markInvalid(usuario, 'El usuario debe tener al menos 3 caracteres.');
    ok = false;
  }
  if (pass.value.length < 8 || !/[A-Z]/.test(pass.value) || !/[0-9]/.test(pass.value)) {
    markInvalid(pass, 'Mínimo 8 caracteres, con una mayúscula y un número.');
    ok = false;
  }
  if (confirmar.value !== pass.value) {
    markInvalid(confirmar, 'Las contraseñas no coinciden.');
    ok = false;
  }
  return ok;
}

function validateLogin(form) {
  let ok = true;
  const usuario = form.querySelector('#usuario');
  const pass = form.querySelector('#contrasena');
  [usuario, pass].forEach(clearInvalid);

  if (!usuario.value.trim()) { markInvalid(usuario, 'Ingrese su usuario.'); ok = false; }
  if (!pass.value) { markInvalid(pass, 'Ingrese su contraseña.'); ok = false; }
  return ok;
}

function setLoading(button, isLoading, loadingText = 'Procesando…') {
  if (!button) return;
  if (isLoading) {
    button.dataset.originalText = button.textContent;
    button.textContent = loadingText;
    button.disabled = true;
  } else {
    button.textContent = button.dataset.originalText || button.textContent;
    button.disabled = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const regForm = document.querySelector('#form-registro');
  if (regForm) {
    regForm.addEventListener('submit', (e) => {
      if (!validateRegistro(regForm)) {
        e.preventDefault();
        return;
      }
      setLoading(regForm.querySelector('button[type="submit"]'), true, 'Creando cuenta…');
    });
  }

  const loginForm = document.querySelector('#form-login');
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      if (!validateLogin(loginForm)) {
        e.preventDefault();
        return;
      }
      setLoading(loginForm.querySelector('button[type="submit"]'), true, 'Ingresando…');
    });
  }

  initSeatMap();
});

/* ---------------- Mapa de asientos (fetch + estado de carga real) ---------------- */
function initSeatMap() {
  const grid = document.querySelector('[data-seat-grid]');
  if (!grid) return;

  const detail = document.querySelector('#seat-detail');
  const info = document.querySelector('#seat-info');
  const confirmBtn = document.querySelector('#seat-confirm');
  const cancelBtn = document.querySelector('#seat-cancel');
  let seatSelected = null;

  grid.addEventListener('click', (e) => {
    const seat = e.target.closest('.seat');
    if (!seat || seat.classList.contains('seat--taken')) return;

    grid.querySelectorAll('.seat--selected').forEach((s) => s.classList.remove('seat--selected'));
    seat.classList.add('seat--selected');
    seatSelected = seat.dataset.seatId;

    info.textContent = `Asiento seleccionado: ${seatSelected}`;
    detail.classList.add('is-visible');
  });

  cancelBtn?.addEventListener('click', () => {
    detail.classList.remove('is-visible');
    grid.querySelectorAll('.seat--selected').forEach((s) => s.classList.remove('seat--selected'));
    seatSelected = null;
  });

  confirmBtn?.addEventListener('click', async () => {
    if (!seatSelected) return;

    setLoading(confirmBtn, true, 'Reservando…');
    try {
      const formData = new FormData();
      formData.append('id_asiento', seatSelected);
      formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

      const response = await fetch('reservar.php', { method: 'POST', body: formData });
      const data = await response.json();

      if (data.ok) {
        window.location.href = `ticket.php?ticket=${encodeURIComponent(data.ticket)}`;
        return;
      }

      await Swal.fire({ icon: 'warning', title: 'No se pudo reservar', text: data.message });
      window.location.reload(); // refresca el mapa para reflejar el estado real
    } catch (err) {
      await Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'Intente de nuevo en unos segundos.' });
    } finally {
      setLoading(confirmBtn, false);
    }
  });
}

/** Confirmación reutilizable antes de acciones destructivas (eliminar usuario, resetear asientos). */
function confirmarAccion({ title, text, confirmText = 'Sí, continuar' }) {
  return Swal.fire({
    icon: 'warning',
    title,
    text,
    showCancelButton: true,
    confirmButtonText: confirmText,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
  }).then((r) => r.isConfirmed);
}
