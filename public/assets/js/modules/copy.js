/**
 * Tombol salin teks (mis. nomor virtual account) ke clipboard.
 */
import { toast } from './toast.js';

export function initCopy() {
  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(button.dataset.copy);
        toast('Disalin ke clipboard.');
      } catch {
        toast('Gagal menyalin. Salin manual nomor tersebut.', 'error');
      }
    });
  });
}
