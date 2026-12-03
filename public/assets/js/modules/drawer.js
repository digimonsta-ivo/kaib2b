/**
 * Drawer sidebar untuk HP: buka/tutup, tutup dengan Escape atau ketuk latar,
 * dan kembalikan fokus ke tombol pembuka (aksesibilitas keyboard).
 */
export function initDrawer() {
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.querySelector('.drawer-backdrop');
  if (!sidebar || !backdrop) return;

  let opener = null;
  const openers = document.querySelectorAll('[data-drawer-open]');

  const setOpen = (open) => {
    sidebar.classList.toggle('is-open', open);
    backdrop.classList.toggle('is-open', open);
    openers.forEach((btn) => btn.setAttribute('aria-expanded', String(open)));
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) {
      sidebar.querySelector('a, button')?.focus({ preventScroll: true });
    } else {
      opener?.focus({ preventScroll: true });
    }
  };

  openers.forEach((btn) => btn.addEventListener('click', () => { opener = btn; setOpen(true); }));
  document.querySelectorAll('[data-drawer-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) setOpen(false);
  });
  // Saat layar dilebarkan ke desktop, pastikan scroll body tidak terkunci
  window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { if (e.matches) setOpen(false); });
}
