/**
 * Tombol tukar stasiun asal/tujuan pada form pencarian jadwal.
 */
export function initSwap() {
  document.querySelectorAll('[data-swap-stations]').forEach((button) => {
    button.addEventListener('click', () => {
      const form = button.closest('form');
      const from = form.querySelector('[name="asal"]');
      const to = form.querySelector('[name="tujuan"]');
      [from.value, to.value] = [to.value, from.value];
    });
  });
}
