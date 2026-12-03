/**
 * Titik masuk JavaScript (ES module) untuk semua halaman.
 * Hanya menyalakan modul kecil berdasarkan elemen yang ada di halaman.
 */
import { initDrawer } from './modules/drawer.js';
import { initToasts } from './modules/toast.js';
import { initConfirm } from './modules/confirm.js';
import { initForms } from './modules/forms.js';
import { initReveal } from './modules/reveal.js';

initDrawer();
initToasts();
initConfirm();
initForms();
initReveal();

// Modul khusus halaman dimuat hanya bila dibutuhkan (hemat unduhan di HP)
if (document.querySelector('[data-passenger-picker]')) {
  import('./modules/passenger-picker.js').then((m) => m.initPassengerPicker());
}
if (document.querySelector('[data-seat-tabs]')) {
  import('./modules/tabs.js').then((m) => m.initTabs());
}
if (document.querySelector('[data-copy]')) {
  import('./modules/copy.js').then((m) => m.initCopy());
}
if (document.querySelector('[data-demo-login]')) {
  import('./modules/demo-login.js').then((m) => m.initDemoLogin());
}
if (document.querySelector('[data-swap-stations]')) {
  import('./modules/swap.js').then((m) => m.initSwap());
}
if (document.querySelector('[data-train-select]')) {
  import('./modules/fare-classes.js').then((m) => m.initFareClasses());
}
if (document.querySelector('[data-countdown]')) {
  import('./modules/countdown.js').then((m) => m.initCountdown());
}
