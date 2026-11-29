/**
 * DigiStore — Native multi-step checkout.
 * Distributes WooCommerce's own nodes into Information → Payment → Review
 * steps without nesting forms, breaking validation, AJAX fragments,
 * gateways or order creation.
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

  /* ============================================================
     DISTRIBUTE native nodes into steps (idempotent — re-run safe)
     ============================================================ */
  function distribute() {
    const paySlot = $('#dsPaySlot');
    const termsSlot = $('#dsTermsSlot');
    const placeSlot = $('#dsPlaceSlot');
    if (!paySlot) return;

    // Prefer the payment box rendered inside #order_review (fresh from the
    // server); fall back to the one already living in the payment slot.
    let pay = $('#order_review #payment') || paySlot.querySelector('#payment') || $('#payment');
    if (pay && pay.parentNode !== paySlot) paySlot.appendChild(pay);

    // Defensive: never leave duplicate #payment nodes behind.
    $$('#payment').forEach(el => { if (el !== pay) el.remove(); });

    // WooCommerce replaces .woocommerce-checkout-payment in place on every
    // update_order_review response, so the fresh terms + place-order nodes
    // arrive inside #payment. Replace the stale copies in the review step
    // instead of piling up duplicates (which caused stale nonces).
    const freshTerms = pay && pay.querySelector('.woocommerce-terms-and-conditions-wrapper');
    if (freshTerms && termsSlot) {
      termsSlot.innerHTML = '';
      termsSlot.appendChild(freshTerms);
    }
    const freshPlace = pay && pay.querySelector('#place_order');
    if (freshPlace && placeSlot) {
      placeSlot.innerHTML = '';
      placeSlot.appendChild(freshPlace);
    }

    // Placeholder text while payment loads.
    const ph = paySlot.querySelector('p.muted');
    if (ph && pay) ph.remove();
  }
  distribute();

  // WooCommerce re-renders the payment box on address/shipping/coupon
  // changes — put everything back after every refresh.
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_checkout', () => {
      distribute();
      fetchSummary();
    });
  }

  /* ============================================================
     STEPS
     ============================================================ */
  function goTo(step) {
    current = Math.max(0, Math.min(2, step));
    panels.forEach((p, i) => p.classList.toggle('active', i === current));
    indicators.forEach((s, i) => {
      s.classList.remove('active', 'done');
      if (i < current) s.classList.add('done');
      if (i === current) s.classList.add('active');
      const num = $('.num', s);
      if (num) {
        num.innerHTML = i < current ? '<i class="fa-solid fa-check"></i>' : (i + 1);
      }
    });
    if (current === 2) fillReview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function fieldLabel(el) {
    const row = el.closest('.form-row');
    const lab = row ? row.querySelector('label') : null;
    return lab ? lab.textContent.trim() : 'This field';
  }

  function validateStep(idx) {
    const panel = panels[idx];
    if (!panel) return true;
    let firstBad = null;
    $$('input, select, textarea', panel).forEach(el => {
      if (!el.required && el.type !== 'email') return;
      if (el.offsetParent === null && el.type !== 'hidden') return;
      if (el.disabled) return;
      const row = el.closest('.form-row');
      let ok = true;
      if (el.type === 'email' && el.value.trim()) {
        ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim());
      } else if (el.required) {
        ok = el.value.trim().length > 0;
      }
      if (row) row.classList.toggle('woocommerce-invalid', !ok);
      if (!ok && !firstBad) firstBad = el;
    });
    if (firstBad) {
      window.digistoreToast?.('Please fill in all required fields', 'fa-circle-exclamation');
      firstBad.focus({ preventScroll: false });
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
    }
  });

  // Clear invalid state while typing.
  document.addEventListener('input', (e) => {
    const row = e.target.closest?.('.form-row.woocommerce-invalid');
    if (row && e.target.value.trim()) row.classList.remove('woocommerce-invalid');
  });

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
    return el ? el.value.trim() : '';
  }
  function fillReview() {
    const box = $('#dsReviewCards');
    if (!box || !form) return;
    const method = form.querySelector('input[name="payment_method"]:checked');
    const methodTitle = method ? (method.closest('li')?.querySelector('label')?.textContent.trim() || method.value) : '—';
    const addr = [val('billing_address_1'), val('billing_city'), val('billing_state'), val('billing_postcode'), val('billing_country')].filter(Boolean).join(', ');
    const total = $('#order_review .order-total .woocommerce-Price-amount')?.textContent.trim()
      || $('#dsSumTotal')?.textContent.trim() || '';
    const cards = [
      { icon: 'fa-user', label: 'Contact', value: [val('billing_first_name'), val('billing_last_name')].filter(Boolean).join(' ') || '—', sub: val('billing_email') || '—', goto: 0 },
      { icon: 'fa-location-dot', label: 'Billing', value: addr || '—', sub: '', goto: 0 },
      { icon: 'fa-credit-card', label: 'Payment', value: methodTitle, sub: '', goto: 1 },
      { icon: 'fa-bag-shopping', label: 'Total', value: total || '—', sub: '', goto: null },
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
