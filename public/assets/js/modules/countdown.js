/**
 * Hitung mundur batas tahan kursi: "1 hari 4 jam 12 menit lagi".
 */
export function initCountdown() {
  const nodes = document.querySelectorAll('[data-countdown]');
  const render = () => {
    nodes.forEach((node) => {
      const diff = new Date(node.dataset.countdown).getTime() - Date.now();
      if (diff <= 0) { node.textContent = 'waktu habis, muat ulang halaman'; return; }
      const minutes = Math.floor(diff / 60000);
      const d = Math.floor(minutes / 1440);
      const h = Math.floor((minutes % 1440) / 60);
      const m = minutes % 60;
      node.textContent = `${d ? d + ' hari ' : ''}${h} jam ${m} menit lagi`;
    });
  };
  render();
  setInterval(render, 30000);
}
