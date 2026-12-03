/**
 * Perilaku form umum:
 *  - tombol submit menampilkan loading dan mencegah klik ganda;
 *  - validasi bawaan browser menampilkan pesan di bawah input (pelengkap validasi server);
 *  - elemen [data-href] (baris tabel) bisa diklik seperti tautan;
 *  - select [data-autosubmit] langsung mengirim form filter.
 */
export function initForms() {
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
    if (form.dataset.confirm && form.dataset.confirmed !== '1') return;
    const button = event.submitter || form.querySelector('[type="submit"]');
    if (button && form.method.toLowerCase() === 'post') {
      button.classList.add('is-loading');
      button.setAttribute('aria-busy', 'true');
      // Kirim nilai tombol (name/value) yang akan hilang saat disabled
      if (button.name) {
        const hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: button.name, value: button.value });
        form.append(hidden);
      }
      setTimeout(() => { button.disabled = true; }, 0);
    }
  });

  document.addEventListener('invalid', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLElement)) return;
    event.preventDefault();
    showFieldError(input, input.validationMessage);
    if (!document.querySelector('[aria-invalid="true"]:focus')) input.focus();
  }, true);

  document.addEventListener('input', (event) => {
    const input = event.target;
    if (input instanceof HTMLElement && input.getAttribute('aria-invalid') === 'true' && input.checkValidity?.()) {
      input.removeAttribute('aria-invalid');
      input.closest('.field')?.querySelector('.field-error[data-client]')?.remove();
    }
  });

  document.querySelectorAll('[data-href]').forEach((row) => {
    row.classList.add('is-clickable');
    row.addEventListener('click', (event) => {
      if (event.target.closest('a, button, input, label, form')) return;
      window.location.href = row.dataset.href;
    });
  });

  document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
  });
}

function showFieldError(input, message) {
  input.setAttribute('aria-invalid', 'true');
  const field = input.closest('.field');
  if (!field) return;
  let error = field.querySelector('.field-error');
  if (!error) {
    error = document.createElement('p');
    error.className = 'field-error';
    error.dataset.client = '1';
    field.append(error);
  }
  error.textContent = message;
}
