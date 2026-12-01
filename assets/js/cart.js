/**
 * DigiStore — Cart page: delegated steppers + automatic update across AJAX refreshes.
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);

  function hideUpdateBtn() {
    const cart = $('#dsCart');
    if (cart) cart.classList.remove('is-updating');
    const btn = $('form.woocommerce-cart-form button[name="update_cart"]');
    if (btn) btn.style.display = 'none';
  }
  hideUpdateBtn();

  let timer = null;
  function schedule() {
    const cart = $('#dsCart');
    const form = $('form.woocommerce-cart-form');
    if (!form) return;
    const updateBtn = $('button[name="update_cart"]', form);
    if (updateBtn) {
      updateBtn.disabled = false;
      updateBtn.removeAttribute('aria-disabled');
    }
    if (cart) cart.classList.add('is-updating');
    clearTimeout(timer);
    timer = setTimeout(() => {
      const freshForm = $('form.woocommerce-cart-form');
      if (!freshForm) return;
      const freshBtn = $('button[name="update_cart"]', freshForm);
      if (freshBtn) {
        freshBtn.disabled = false;
        freshBtn.click();
      } else {
        freshForm.submit();
      }
    }, 600);
  }

  // Delegated stepper clicks survive WooCommerce AJAX cart DOM replacements.
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('#dsCart .ds-stepper__btn');
    if (!btn) return;
    const stepper = btn.closest('.ds-stepper');
    const input = stepper ? $('input.qty', stepper) : null;
    if (!input) return;
    const stepAttr = parseFloat(input.step || '1') || 1;
    const dir = parseInt(btn.dataset.step, 10) || 1;
    const min = input.min !== '' ? parseFloat(input.min) : 0;
    const max = input.max !== '' && parseFloat(input.max) > 0 ? parseFloat(input.max) : 9999;
    let val = (parseFloat(input.value) || 0) + (dir * stepAttr);
    val = Math.max(min, Math.min(max, val));
    input.value = val;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  // Delegated qty change inside cart form auto-updates.
  document.addEventListener('change', (e) => {
    if (e.target && e.target.matches('form.woocommerce-cart-form input.qty')) {
      schedule();
    }
  });

  // Re-hide update button & clear loading state after WooCommerce replaces cart markup.
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_wc_div updated_cart_totals wc_fragments_refreshed', hideUpdateBtn);
  }
})();
