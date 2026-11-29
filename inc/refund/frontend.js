/* DigiStore Refund Request Center — Frontend */
(function() {
    'use strict';
    var root = document.querySelector('.dsr');
    if (!root) return;
    var nonce = root.dataset.nonce || (window.dsrFrontend && dsrFrontend.nonce) || '';
    var ajaxUrl = (window.dsrFrontend && dsrFrontend.ajaxUrl) || '/wp-admin/admin-ajax.php';
    var strings = (window.dsrFrontend && dsrFrontend.strings) || {};

    function post(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', nonce);
        Object.keys(data || {}).forEach(function(k) { fd.append(k, data[k]); });
        return fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function(r) { return r.json(); });
    }

    function notice(msg, isError) {
        var el = document.createElement('div');
        el.className = 'dsr-notice ' + (isError ? 'error' : 'success');
        el.setAttribute('role', isError ? 'alert' : 'status');
        el.textContent = msg;
        root.insertBefore(el, root.firstChild);
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        setTimeout(function() { el.style.opacity = '0'; setTimeout(function() { el.remove(); }, 300); }, 5000);
    }

    /* Item picker → sync order_id + max hint */
    var itemSel = root.querySelector('#dsrItem');
    var orderInput = root.querySelector('#dsrOrderId');
    var maxHint = root.querySelector('#dsrMaxHint');
    var eligHint = root.querySelector('#dsrEligHint');
    var amountInput = root.querySelector('#dsrAmount');
    function syncItem() {
        if (!itemSel) return;
        var opt = itemSel.options[itemSel.selectedIndex];
        if (!opt || !opt.value) {
            if (orderInput) orderInput.value = '';
            if (maxHint) maxHint.textContent = '';
            if (amountInput) { amountInput.removeAttribute('max'); amountInput.value = ''; }
            return;
        }
        if (orderInput) orderInput.value = opt.dataset.order || '';
        var max = parseFloat(opt.dataset.max || '0');
        if (maxHint) maxHint.textContent = 'Maximum refundable: ' + max.toFixed(2);
        if (amountInput) {
            amountInput.setAttribute('max', max.toFixed(2));
            if (!amountInput.value) amountInput.value = max.toFixed(2);
        }
        if (eligHint && opt.disabled) eligHint.textContent = opt.text;
        else if (eligHint) eligHint.textContent = '';
    }
    if (itemSel) {
        itemSel.addEventListener('change', syncItem);
        syncItem();
    }

    /* Create form (AJAX, double-submit guard) */
    var createForm = root.querySelector('#dsrCreateForm');
    if (createForm) {
        var submitting = false;
        createForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (submitting) return;
            var amount = parseFloat(amountInput ? amountInput.value : '0');
            if (!(amount > 0)) { notice(strings.noAmount || 'Enter a valid refund amount.', true); return; }
            submitting = true;
            var btn = createForm.querySelector('button[type="submit"]');
            var original = btn ? btn.textContent : '';
            if (btn) { btn.disabled = true; btn.textContent = strings.processing || 'Processing…'; }
            var fd = new FormData(createForm);
            fd.append('nonce', nonce);
            fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success) {
                        notice(res.data.message || 'Done.');
                        setTimeout(function() { window.location.href = res.data.url; }, 600);
                    } else {
                        notice((res && res.data && res.data.message) || (strings.error || 'Error'), true);
                    }
                })
                .catch(function() { notice(strings.error || 'Error', true); })
                .finally(function() {
                    submitting = false;
                    if (btn) { btn.disabled = false; btn.textContent = original || (strings.submit || 'Submit Request'); }
                });
        });
        /* Auto-open context: preselected item already synced */
    }

    /* Cancel */
    root.querySelectorAll('.dsr-btn-cancel').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.confirm(strings.confirmCancel || 'Cancel this refund request?')) return;
            btn.disabled = true;
            post('dsr_cancel', { refund_id: btn.dataset.refundId })
                .then(function(res) {
                    if (res && res.success) { notice(res.data.message || 'Done.'); setTimeout(function() { location.reload(); }, 600); }
                    else notice((res && res.data && res.data.message) || 'Failed', true);
                })
                .catch(function() { notice('Request failed', true); })
                .finally(function() { btn.disabled = false; });
        });
    });

    /* Support ticket modal */
    var modal = root.querySelector('#dsrTicketModal');
    var ticketRefund = null;
    root.querySelectorAll('.dsr-btn-ticket').forEach(function(btn) {
        btn.addEventListener('click', function() {
            ticketRefund = btn.dataset.refundId;
            if (modal) { modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); }
        });
    });
    if (modal) {
        modal.querySelector('.dsr-modal-cancel').addEventListener('click', function() {
            modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true');
        });
        modal.addEventListener('click', function(e) { if (e.target === modal) { modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); } });
        var send = modal.querySelector('#dsrTicketSend');
        if (send) send.addEventListener('click', function() {
            var msg = modal.querySelector('#dsrTicketMsg').value || '';
            send.disabled = true;
            post('dsr_to_ticket', { refund_id: ticketRefund, message: msg })
                .then(function(res) {
                    if (res && res.success) { notice(res.data.message || 'Done.'); setTimeout(function() { window.location.href = res.data.ticket_url; }, 600); }
                    else notice((res && res.data && res.data.message) || 'Failed', true);
                })
                .catch(function() { notice('Request failed', true); })
                .finally(function() { send.disabled = false; });
        });
    }
})();
