/**
 * Halaman masuk (demo): klik akun contoh untuk mengisi email & kata sandi lalu masuk.
 */
export function initDemoLogin() {
  const form = document.querySelector('form[action="/login"]');
  const panel = document.querySelector('[data-demo-password]');
  if (!form || !panel) return;
  document.querySelectorAll('[data-demo-login]').forEach((button) => {
    button.addEventListener('click', () => {
      form.querySelector('#email').value = button.dataset.demoLogin;
      form.querySelector('#password').value = panel.dataset.demoPassword; // dari .env (DEMO_PASSWORD), bukan ditulis di JS
      form.requestSubmit();
    });
  });
}
