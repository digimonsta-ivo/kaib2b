/**
 * Animasi muncul saat elemen masuk layar (IntersectionObserver, bukan event scroll).
 */
export function initReveal() {
  const items = document.querySelectorAll('.reveal');
  if (!items.length) return;
  if (!('IntersectionObserver' in window)) {
    items.forEach((el) => el.classList.add('is-visible'));
    return;
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
  items.forEach((el, index) => {
    el.style.transitionDelay = `${Math.min(index % 6, 5) * 50}ms`;
    observer.observe(el);
  });
}
