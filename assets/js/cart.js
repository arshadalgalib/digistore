/**
 * DigiStore — Cart page: steppers + automatic update (no manual button).
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const cart = $('#dsCart');
  if (!cart) return;
  const form = $('form.woocommerce-cart-form', cart);
  if (!form) return;
  const updateBtn = $('button[name="update_cart"]', form);
  // Auto-update replaces the manual button; hide it (no-JS users still see it).
  if (updateBtn) updateBtn.style.display = 'none';

  let timer = null;
  function schedule() {
    if (updateBtn) updateBtn.disabled = false;
    cart.classList.add('is-updating');
    clearTimeout(timer);
    timer = setTimeout(() => {
      if (updateBtn) updateBtn.click();
      else form.submit();
    }, 600);
  }

  // Stepper buttons.
  $$('.ds-stepper', cart).forEach(stepper => {
    const input = $('input.qty', stepper);
    if (!input) return;
    $$('.ds-stepper__btn', stepper).forEach(btn => {
      btn.addEventListener('click', () => {
        const step = parseInt(btn.dataset.step, 10) || 1;
        const min = parseFloat(input.min || 0);
        const max = parseFloat(input.max || 9999);
        let val = (parseFloat(input.value) || 0) + step;
        val = Math.max(min, Math.min(max, val));
        input.value = val;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    input.addEventListener('change', schedule);
  });

  // Fallback: any qty change in the form auto-updates.
  form.addEventListener('change', (e) => {
    if (e.target.matches('input.qty')) schedule();
  });
})();
