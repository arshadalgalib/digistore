/**
 * DigiStore — Native multi-step checkout.
 * Keeps WooCommerce's #order_review and #payment DOM 100% intact in the
 * final step (no node moving/ripping) so Stripe Payment Element, PayPal
 * Smart Buttons, Klarna, Square, and all WooCommerce gateways work reliably.
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  document.body.classList.add('ds-js');

  const form = $('form.checkout.woocommerce-checkout');
  const panels = [$('#dsStep0'), $('#dsStep1'), $('#dsStep2')].filter(Boolean);
  const indicators = $$('#dsStepsInd .hdr__step');
  let current = 0;
  let paymentEntered = false;

  /* ============================================================
     STEPS
     ============================================================ */
  function goTo(step) {
    current = Math.max(0, Math.min(panels.length - 1, step));
    panels.forEach((p, i) => p.classList.toggle('active', i === current));
    indicators.forEach((s, i) => {
      s.classList.remove('active', 'done');
      if (i < current) s.classList.add('done');
      if (i === current) s.classList.add('active');
      s.setAttribute('aria-current', i === current ? 'step' : 'false');
      const num = $('.num', s);
      if (num) {
        num.innerHTML = i < current ? '<i class="fa-solid fa-check"></i>' : (i + 1);
      }
    });
    if (current === 1) fillReview();
    if (current === 2) {
      // Trigger resize + WC checkout refresh once visible so embedded payment iframes (Stripe/PayPal) size accurately.
      try { window.dispatchEvent(new Event('resize')); } catch (e) {}
      if (!paymentEntered && window.jQuery) {
        paymentEntered = true;
        window.jQuery(document.body).trigger('update_checkout');
      }
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function isFieldVisible(el, row) {
    if (el.disabled || el.type === 'hidden') return false;
    // Select2 hides the native <select> with select2-hidden-accessible while rendering a visible container.
    if (el.classList.contains('select2-hidden-accessible')) {
      const container = row ? row.querySelector('.select2-container') : null;
      return container ? container.offsetParent !== null : true;
    }
    if (row && row.offsetParent === null) return false;
    return el.offsetParent !== null;
  }

  function validateStep(idx) {
    const panel = panels[idx];
    if (!panel) return true;
    let firstBad = null;
    $$('input, select, textarea', panel).forEach(el => {
      const row = el.closest('.form-row');
      const isReq = el.required || (row && row.classList.contains('validate-required'));
      const isEmail = el.type === 'email' || (row && row.classList.contains('validate-email'));
      if (!isReq && !isEmail) return;
      if (!isFieldVisible(el, row)) return;
      // Skip shipping fields when "Ship to a different address?" is unchecked.
      const shipWrap = el.closest('.shipping_address');
      if (shipWrap) {
        const shipToggle = $('#ship-to-different-address-checkbox');
        if (shipToggle && !shipToggle.checked) return;
      }
      // Skip account password/username when "Create an account?" is unchecked.
      const accWrap = el.closest('.create-account');
      if (accWrap) {
        const accToggle = $('#createaccount');
        if (accToggle && !accToggle.checked) return;
      }

      const valStr = el.type === 'checkbox' || el.type === 'radio'
        ? (el.checked ? '1' : '')
        : String(el.value || '').trim();
      let ok = true;
      if (isReq && valStr.length === 0) {
        ok = false;
      } else if (isEmail && valStr.length > 0) {
        ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valStr);
      }
      if (row) {
        row.classList.toggle('woocommerce-invalid', !ok);
        row.classList.toggle('woocommerce-validated', ok);
      }
      if (!ok && !firstBad) firstBad = el;
    });
    if (firstBad) {
      window.digistoreToast?.('Please fill in all required fields', 'fa-circle-exclamation');
      const row = firstBad.closest('.form-row');
      const focusTarget = firstBad.classList.contains('select2-hidden-accessible')
        ? (row?.querySelector('.select2-selection') || firstBad)
        : firstBad;
      focusTarget.focus?.({ preventScroll: false });
      (row || focusTarget).scrollIntoView?.({ behavior: 'smooth', block: 'center' });
      return false;
    }
    return true;
  }

  document.addEventListener('click', (e) => {
    const next = e.target.closest('[data-next]');
    if (next) {
      e.preventDefault();
      if (validateStep(current)) goTo(current + 1);
      return;
    }
    const prev = e.target.closest('[data-prev]');
    if (prev) {
      e.preventDefault();
      goTo(current - 1);
      return;
    }
    const ind = e.target.closest('#dsStepsInd .hdr__step');
    if (ind) {
      const target = parseInt(ind.dataset.step, 10);
      if (!isNaN(target) && target < current) {
        e.preventDefault();
        goTo(target);
      }
    }
  });

  // Clear invalid state while typing / selecting.
  const clearInvalid = (e) => {
    const row = e.target.closest?.('.form-row.woocommerce-invalid');
    if (row && String(e.target.value || '').trim()) row.classList.remove('woocommerce-invalid');
  };
  document.addEventListener('input', clearInvalid);
  document.addEventListener('change', clearInvalid);

  // WooCommerce events: refresh live summary and bounce back to Step 0 if server validation fails on Step 1 fields.
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_checkout', () => {
      fetchSummary();
      if (current === 1) fillReview();
    });
    window.jQuery(document.body).on('checkout_error', () => {
      if (current !== 0 && panels[0]) {
        const hasStep0Err = panels[0].querySelector('.woocommerce-invalid, .woocommerce-invalid-required-field');
        const noticeText = $('.woocommerce-NoticeGroup-checkout, .woocommerce-error')?.textContent || '';
        if (hasStep0Err || /\b(billing|shipping|email|phone|postcode|zip|address|first name|last name)\b/i.test(noticeText)) {
          goTo(0);
        }
      }
    });
  }

  /* ============================================================
     COUPON (native form lives in the summary, outside the checkout form)
     ============================================================ */
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-ds-coupon]');
    if (!trigger) return;
    e.preventDefault();
    const slot = $('#dsCouponSlot');
    const toggle = slot?.querySelector('.showcoupon');
    if (toggle) {
      toggle.click();
      slot.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
      slot?.querySelector('#coupon_code')?.focus();
    }
  });

  /* ============================================================
     REVIEW CARDS
     ============================================================ */
  const esc = s => String(s || '').replace(/[<>&"]/g, c => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]));
  function val(name) {
    const el = form?.querySelector(`[name="${name}"]`);
    if (!el) return '';
    if (el.tagName === 'SELECT') {
      return el.options[el.selectedIndex]?.textContent.trim() || el.value.trim();
    }
    return el.value.trim();
  }
  function fillReview() {
    const box = $('#dsReviewCards');
    if (!box || !form) return;
    const addr = [val('billing_address_1'), val('billing_city'), val('billing_state'), val('billing_postcode'), val('billing_country')].filter(Boolean).join(', ');
    const total = $('#order_review .order-total .woocommerce-Price-amount')?.textContent.trim()
      || $('#dsSumTotal')?.textContent.trim() || '';
    const cards = [
      { icon: 'fa-user', label: 'Contact', value: [val('billing_first_name'), val('billing_last_name')].filter(Boolean).join(' ') || '—', sub: val('billing_email') || '—', goto: 0 },
      { icon: 'fa-location-dot', label: 'Billing', value: addr || '—', sub: val('billing_phone') || '', goto: 0 },
      { icon: 'fa-bag-shopping', label: 'Order total', value: total || '—', sub: '', goto: null },
    ];
    box.innerHTML = cards.map(c => `
      <div class="rev-card">
        <p class="lbl"><i class="fa-solid ${c.icon}"></i> ${esc(c.label)}</p>
        <p class="val">${esc(c.value)}</p>
        ${c.sub ? `<p class="sub">${esc(c.sub)}</p>` : ''}
        ${c.goto !== null ? `<button type="button" class="btn btn--xs btn--ghost" data-goto="${c.goto}">Edit</button>` : ''}
      </div>`).join('');
  }
  document.addEventListener('click', (e) => {
    const g = e.target.closest('[data-goto]');
    if (g) { e.preventDefault(); goTo(+g.dataset.goto); }
  });

  /* ============================================================
     LIVE ORDER SUMMARY (real cart data via AJAX)
     ============================================================ */
  const sumItems = $('#dsSumItems');
  const sumLines = $('#dsSumLines');
  const sumTotal = $('#dsSumTotal');

  window.digistoreCheckoutSummary = function () {
    if (!window.digistoreData?.ajaxUrl || !sumItems) return Promise.resolve();
    const body = new FormData();
    body.append('action', 'digistore_checkout_summary');
    body.append('nonce', window.digistoreData.nonce);
    return fetch(window.digistoreData.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (!res || !res.success || !res.data) return;
        sumItems.innerHTML = res.data.items || '';
        sumLines.innerHTML = res.data.lines || '';
        if (sumTotal && res.data.total) sumTotal.innerHTML = res.data.total;
      })
      .catch(() => {});
  };
  function fetchSummary() { window.digistoreCheckoutSummary(); }
  fetchSummary();

  // Summary qty steppers + remove → update WC cart, then refresh checkout.
  $('#dsSummary')?.addEventListener('click', (e) => {
    const step = e.target.closest('[data-cqty]');
    const del = e.target.closest('[data-cdel]');
    if (step || del) {
      e.preventDefault();
      const key = (step || del).dataset.cqty || (del && del.dataset.cdel);
      const op = step ? (step.dataset.cqtyDir === 'dec' ? 'dec' : 'inc') : 'del';
      window.digistoreRefreshWcCart?.(op, key)?.then(() => {
        if (window.jQuery) window.jQuery(document.body).trigger('update_checkout');
        else fetchSummary();
      });
      return;
    }
  });

  /* ============================================================
     THANK-YOU helpers
     ============================================================ */
  $('#dsCopyOrder')?.addEventListener('click', (e) => {
    e.preventDefault();
    navigator.clipboard?.writeText($('#dsOrderId')?.textContent.trim() || '');
    window.digistoreToast?.('Order ID copied', 'fa-copy');
  });
})();
