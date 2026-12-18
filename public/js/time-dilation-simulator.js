(() => {
  const section = document.querySelector('.time-dilation-simulator');
  const controls = section?.querySelector('[data-time-dilation-controls]');
  const slider = section?.querySelector('#time-dilation-speed');
  const result = section?.querySelector('[data-time-dilation-result]');

  if (!controls || !slider || !result) return;

  const format = new Intl.NumberFormat('it-IT', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });

  function updateResult() {
    const percent = slider.valueAsNumber;
    const time = 10 * Math.sqrt(1 - (percent / 100) ** 2);
    result.textContent = `Tempo proprio dell’orologio in moto al ${percent}% di c: ${format.format(time)} secondi`;
  }

  slider.addEventListener('input', () => {
    updateResult();
    section.dispatchEvent(new Event('kairus:interactive-result'));
  });
  updateResult();
  controls.hidden = false;
})();
