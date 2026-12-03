/**
 * Pemilih penumpang di wizard pesanan bulk:
 * pencarian & filter divisi tanpa reload, pilih semua yang tampil, batas maksimal kursi,
 * dan total harga yang ikut diperbarui di ringkasan & bilah bawah.
 */
const rupiah = (value) => 'Rp' + new Intl.NumberFormat('id-ID').format(value);

export function initPassengerPicker() {
  const form = document.querySelector('[data-passenger-picker]');
  if (!form) return;

  const price = Number(form.dataset.price);
  const max = Number(form.dataset.max);
  const items = [...form.querySelectorAll('.picker-item')];
  const boxes = items.map((item) => item.querySelector('input'));
  const search = form.querySelector('[data-picker-search]');
  const division = form.querySelector('[data-picker-division]');
  const submit = form.querySelector('[data-picker-submit]');
  const visibleInfo = form.querySelector('[data-picker-visible]');
  const emptyInfo = form.querySelector('[data-picker-empty]');

  const update = () => {
    const count = boxes.filter((box) => box.checked).length;
    form.querySelectorAll('[data-picker-count]').forEach((el) => { el.textContent = count; });
    form.querySelectorAll('[data-picker-total]').forEach((el) => { el.textContent = rupiah(count * price); });
    submit.disabled = count === 0 || count > max;
    // Kunci kotak yang belum dipilih jika sudah mencapai batas kursi
    boxes.forEach((box) => {
      if (box.dataset.locked === '1') return;
      box.disabled = !box.checked && count >= max;
    });
  };

  const applyFilter = () => {
    const term = search.value.trim().toLowerCase();
    const div = division.value;
    let visible = 0;
    items.forEach((item) => {
      const match = (!term || item.dataset.name.includes(term)) && (!div || item.dataset.division === div);
      item.hidden = !match;
      if (match) visible++;
    });
    visibleInfo.textContent = `${visible} karyawan tampil`;
    if (emptyInfo) emptyInfo.hidden = visible > 0;
  };

  boxes.forEach((box) => { if (box.disabled) box.dataset.locked = '1'; });
  form.addEventListener('change', (event) => { if (event.target.matches('input[name="passengers[]"]')) update(); });
  search.addEventListener('input', applyFilter);
  division.addEventListener('change', applyFilter);

  form.querySelector('[data-picker-all]').addEventListener('click', () => {
    let count = boxes.filter((box) => box.checked).length;
    items.forEach((item, index) => {
      const box = boxes[index];
      if (!item.hidden && !box.checked && box.dataset.locked !== '1' && count < max) {
        box.checked = true;
        count++;
      }
    });
    update();
  });

  form.querySelector('[data-picker-clear]').addEventListener('click', () => {
    boxes.forEach((box) => { if (box.dataset.locked !== '1') box.checked = false; });
    update();
  });

  applyFilter();
  update();
}
