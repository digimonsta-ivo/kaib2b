/**
 * Toast: pesan singkat yang hilang otomatis. Flash dari server sudah dirender di HTML;
 * fungsi toast() bisa dipanggil modul lain untuk umpan balik tanpa reload.
 */
const DURATION = 5000;

function dismiss(el) {
  if (!el || el.classList.contains('is-leaving')) return;
  el.classList.add('is-leaving');
  el.addEventListener('animationend', () => el.remove(), { once: true });
  setTimeout(() => el.remove(), 600); // cadangan bila animasi dimatikan
}

function arm(el) {
  let timer = setTimeout(() => dismiss(el), DURATION);
  el.addEventListener('mouseenter', () => clearTimeout(timer));
  el.addEventListener('mouseleave', () => { timer = setTimeout(() => dismiss(el), 2000); });
  el.querySelector('[data-toast-close]')?.addEventListener('click', () => dismiss(el));
}

export function initToasts() {
  document.querySelectorAll('[data-toast]').forEach(arm);
}

export function toast(message, type = 'success') {
  const region = document.getElementById('toast-region');
  if (!region) return;
  const el = document.createElement('div');
  el.className = `toast toast--${type}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  el.innerHTML = '<span class="toast__icon"></span><span class="toast__text"></span>'
    + '<button type="button" class="toast__close" data-toast-close aria-label="Tutup pesan">×</button>';
  el.querySelector('.toast__text').textContent = message;
  region.append(el);
  arm(el);
}
