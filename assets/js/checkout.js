/**
 * DigiStore — single-page WooCommerce checkout enhancements.
 *
 * WooCommerce retains ownership of field validation, order refreshes, payment
 * gateway markup, and submission. This script only keeps the optional theme
 * order summary in sync and preserves existing thank-you-page helpers.
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const sumItems = $('#dsSumItems');
  const sumLines = $('#dsSumLines');
  const sumTotal = $('#dsSumTotal');

  let summaryRequest = null;
  let summaryTimer = 0;

  function updateSummary() {
    if (!window.digistoreData?.ajaxUrl || !sumItems) return Promise.resolve();

    // Keep only the most recent response if several checkout refreshes overlap.
    if (summaryRequest) summaryRequest.abort();
    const request = new AbortController();
    summaryRequest = request;

    const body = new FormData();
    body.append('action', 'digistore_checkout_summary');
    body.append('nonce', window.digistoreData.nonce);

    return fetch(window.digistoreData.ajaxUrl, {
      method: 'POST',
      body,
      credentials: 'same-origin',
      signal: request.signal
    })
      .then(response => {
        if (!response.ok) throw new Error('Checkout summary request failed');
        return response.json();
      })
      .then(res => {
        if (summaryRequest !== request || !res?.success || !res.data) return;
        sumItems.innerHTML = res.data.items || '';
        if (sumLines) sumLines.innerHTML = res.data.lines || '';
        if (sumTotal && res.data.total) sumTotal.innerHTML = res.data.total;
      })
      .catch(error => {
        // A later checkout refresh intentionally aborts an older summary call.
        if (error.name !== 'AbortError') return;
      })
      .finally(() => {
        if (summaryRequest === request) summaryRequest = null;
      });
  }

  function syncNativeTotal() {
    const nativeTotal = $('#order_review .order-total .woocommerce-Price-amount');
    if (nativeTotal && sumTotal) sumTotal.innerHTML = nativeTotal.innerHTML;
  }

  function scheduleSummary() {
    window.clearTimeout(summaryTimer);
    summaryTimer = window.setTimeout(updateSummary, 120);
  }

  // Keep the prior global entry point for integrations that refresh the cart.
  window.digistoreCheckoutSummary = updateSummary;
  syncNativeTotal();
  scheduleSummary();

  // WooCommerce fires this after address, shipping, payment, and coupon refreshes.
  if (window.jQuery) {
    window.jQuery(document.body).on('updated_checkout', () => {
      syncNativeTotal();
      scheduleSummary();
    });
  }

  // Summary quantity controls update the WooCommerce cart, then let WooCommerce
  // refresh its native order review and payment markup in place.
  $('#dsSummary')?.addEventListener('click', event => {
    const step = event.target.closest('[data-cqty]');
    const remove = event.target.closest('[data-cdel]');
    const control = step || remove;
    if (!control) return;

    event.preventDefault();
    const key = step ? step.dataset.cqty : remove.dataset.cdel;
    const operation = step ? (step.dataset.cqtyDir === 'dec' ? 'dec' : 'inc') : 'del';
    const update = window.digistoreRefreshWcCart?.(operation, key);

    if (update && typeof update.then === 'function') {
      update.then(() => {
        if (window.jQuery) {
          window.jQuery(document.body).trigger('update_checkout');
        } else {
          scheduleSummary();
        }
      });
    }
  });

  // Thank-you page helper.
  $('#dsCopyOrder')?.addEventListener('click', event => {
    event.preventDefault();
    const orderId = $('#dsOrderId')?.textContent.trim() || '';
    if (!orderId) return;

    const copy = navigator.clipboard?.writeText(orderId);
    if (copy && typeof copy.then === 'function') {
      copy.then(() => window.digistoreToast?.('Order ID copied', 'fa-copy'))
        .catch(() => window.digistoreToast?.('Unable to copy order ID', 'fa-circle-exclamation'));
    } else {
      window.digistoreToast?.('Copy is not available in this browser', 'fa-circle-exclamation');
    }
  });
})();
