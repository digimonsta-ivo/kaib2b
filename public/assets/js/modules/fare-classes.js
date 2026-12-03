/**
 * Form jadwal (admin): tampilkan isian tarif hanya untuk kelas yang dimiliki kereta terpilih.
 */
export function initFareClasses() {
  const select = document.querySelector('[data-train-select]');
  if (!select) return;
  const sync = () => {
    const classes = (select.selectedOptions[0]?.dataset.classes || '').split(',');
    document.querySelectorAll('[data-fare-class]').forEach((row) => {
      const visible = classes.includes(row.dataset.fareClass);
      row.hidden = !visible;
      row.querySelectorAll('input').forEach((input) => { input.disabled = !visible; input.required = visible; });
    });
  };
  select.addEventListener('change', sync);
  sync();
}
