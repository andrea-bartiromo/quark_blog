(() => {
    'use strict';

    const exercise = document.querySelector('[data-electricity-bill]');
    if (!exercise) return;

    const power = exercise.querySelector('#electricity-bill-power');
    const minutes = exercise.querySelector('#electricity-bill-minutes');
    const result = exercise.querySelector('#electricity-bill-result');
    const usageCalculation = exercise.querySelector('#electricity-bill-usage-calculation');
    const usageCost = exercise.querySelector('#electricity-bill-usage-cost');
    const subtotal = exercise.querySelector('#electricity-bill-subtotal');
    const decimal = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 3 });
    const euro = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' });
    const baseEnergy = 120;
    const pricePerKwh = 0.25;
    const monthlyFixedCosts = 8 + 3 * 2;

    function updateBill() {
      const sessionEnergy = Number(power.value) * Number(minutes.value) / 60000;
      const totalEnergy = baseEnergy + sessionEnergy;
      const consumptionCost = totalEnergy * pricePerKwh;

      result.textContent = 'L’apparecchio aggiunge ' + decimal.format(sessionEnergy)
        + ' kWh ai consumi del mese, per ' + euro.format(sessionEnergy * pricePerKwh)
        + ' nella quota consumi.';
      usageCalculation.textContent = decimal.format(totalEnergy) + ' kWh × 0,25 €/kWh';
      usageCost.textContent = euro.format(consumptionCost);
      subtotal.textContent = euro.format(consumptionCost + monthlyFixedCosts);
    }

    function updateFromSelection() {
      updateBill();
      exercise.dispatchEvent(new Event('kairus:interactive-result'));
    }

    power.addEventListener('change', updateFromSelection);
    minutes.addEventListener('change', updateFromSelection);
    exercise.querySelector('.electricity-bill__options').hidden = false;
})();
