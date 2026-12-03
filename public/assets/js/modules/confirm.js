/**
 * Konfirmasi dengan modal sendiri (bukan window.confirm).
 * Pemakaian di HTML:
 *   <form data-confirm="Pesan..." data-confirm-title="Judul" data-confirm-ok="Ya, hapus"
 *         data-confirm-reason="reason" data-confirm-tone="accent">
 * data-confirm-reason: nama input tersembunyi yang diisi alasan dari textarea modal.
 */
export function initConfirm() {
  const modal = document.getElementById('confirm-modal');
  if (!modal || typeof modal.showModal !== 'function') return;

  const title = modal.querySelector('#confirm-title');
  const message = modal.querySelector('#confirm-message');
  const okButton = modal.querySelector('[data-confirm-ok]');
  const icon = modal.querySelector('[data-confirm-icon]');
  const reasonBox = modal.querySelector('[data-confirm-reason]');
  const reasonInput = modal.querySelector('#confirm-reason-input');
  const reasonError = modal.querySelector('[data-confirm-reason-error]');
  let pendingForm = null;

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    event.preventDefault();
    pendingForm = form;

    const tone = form.dataset.confirmTone || 'danger';
    title.textContent = form.dataset.confirmTitle || 'Yakin melanjutkan?';
    message.textContent = form.dataset.confirm;
    okButton.textContent = form.dataset.confirmOk || 'Ya, lanjutkan';
    okButton.className = `btn ${tone === 'accent' ? 'btn--primary' : 'btn--danger'}`;
    icon.classList.toggle('modal__icon--accent', tone === 'accent');
    reasonBox.hidden = !form.dataset.confirmReason;
    reasonError.hidden = true;
    reasonInput.value = '';
    modal.showModal();
    (form.dataset.confirmReason ? reasonInput : okButton).focus();
  }, true);

  okButton.addEventListener('click', () => {
    if (!pendingForm) return;
    const reasonName = pendingForm.dataset.confirmReason;
    if (reasonName) {
      const value = reasonInput.value.trim();
      if (value.length < 3) {
        reasonError.hidden = false;
        reasonInput.setAttribute('aria-invalid', 'true');
        reasonInput.focus();
        return;
      }
      let hidden = pendingForm.querySelector(`input[name="${reasonName}"]`);
      if (!hidden) {
        hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: reasonName });
        pendingForm.append(hidden);
      }
      hidden.value = value;
    }
    pendingForm.dataset.confirmed = '1';
    modal.close();
    pendingForm.requestSubmit();
  });

  modal.querySelector('[data-confirm-cancel]').addEventListener('click', () => modal.close());
  modal.addEventListener('click', (event) => { if (event.target === modal) modal.close(); });
  modal.addEventListener('close', () => { pendingForm = null; reasonInput.removeAttribute('aria-invalid'); });
}
