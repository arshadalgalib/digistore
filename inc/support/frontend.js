/* DigiStore Support Desk — Frontend JS (vanilla, no dependencies) */
(function() {
    'use strict';

    var root = document.querySelector('.dsp');
    if (!root) return;

    var nonce = root.dataset.nonce || (window.dspFrontend && dspFrontend.nonce) || '';
    var ajaxUrl = (window.dspFrontend && dspFrontend.ajaxUrl) || '/wp-admin/admin-ajax.php';
    var strings = (window.dspFrontend && dspFrontend.strings) || {
        submitting: 'Submitting...',
        failed: 'Failed',
        requestFailed: 'Request failed',
        submitTicket: 'Submit Ticket',
        sending: 'Sending...',
        sendReply: 'Send Reply'
    };

    function request(action, formData) {
        formData = formData || new FormData();
        formData.append('action', action);
        formData.append('nonce', nonce);
        return fetch(ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin' })
            .then(function(r) { return r.json(); });
    }

    function toast(msg, isError) {
        var el = document.createElement('div');
        el.className = 'notice ' + (isError ? 'notice-error' : 'notice-success');
        el.setAttribute('role', isError ? 'alert' : 'status');
        var p = document.createElement('p');
        p.textContent = msg;
        el.appendChild(p);
        root.insertBefore(el, root.firstChild);
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        setTimeout(function() {
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 300);
        }, 4000);
    }

    /* Modal */
    var modal = root.querySelector('#dsp-create-modal');
    function openModal() {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('dsp-locked');
        var field = modal.querySelector('input[name="subject"]');
        if (field) setTimeout(function() { field.focus(); }, 60);
    }
    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('dsp-locked');
        var form = modal.querySelector('form');
        if (form) form.reset();
    }

    root.querySelectorAll('.js-dsp-open').forEach(function(btn) {
        btn.addEventListener('click', openModal);
    });
    root.querySelector('.dsp-close')?.addEventListener('click', closeModal);
    root.querySelector('.dsp-cancel')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal && modal.classList.contains('is-open')) closeModal();
    });

    /* Create */
    var createForm = root.querySelector('.dsp-create-form');
    createForm?.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = createForm.querySelector('button[type="submit"]');
        var original = btn.textContent;
        btn.disabled = true;
        btn.textContent = strings.submitting;
        request('dsp_create', new FormData(createForm))
            .then(function(res) {
                if (res && res.success) {
                    toast(res.data.message || 'Done.');
                    closeModal();
                    setTimeout(function() { location.reload(); }, 500);
                } else {
                    toast((res && res.data && res.data.message) || strings.failed, true);
                }
            })
            .catch(function() { toast(strings.requestFailed, true); })
            .finally(function() { btn.disabled = false; btn.textContent = original || strings.submitTicket; });
    });

    /* Reply */
    var replyForm = root.querySelector('.dsp-reply-form');
    replyForm?.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = replyForm.querySelector('button[type="submit"]');
        var original = btn.textContent;
        btn.disabled = true;
        btn.textContent = strings.sending;
        request('dsp_reply', new FormData(replyForm))
            .then(function(res) {
                if (res && res.success) {
                    toast(res.data.message || 'Done.');
                    setTimeout(function() { location.reload(); }, 500);
                } else {
                    toast((res && res.data && res.data.message) || strings.failed, true);
                }
            })
            .catch(function() { toast(strings.requestFailed, true); })
            .finally(function() { btn.disabled = false; btn.textContent = original || strings.sendReply; });
    });

    /* Auto-open when arriving with order/product context. */
    try {
        var qs = new URLSearchParams(window.location.search);
        if ((qs.get('order_id') || qs.get('product_id')) && !qs.get('ticket') && modal) {
            openModal();
        }
    } catch (err) { /* ignore */ }
})();
