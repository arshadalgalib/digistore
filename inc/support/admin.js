/* DigiStore Support Desk — Admin JS */
(function($) {
    'use strict';

    if (typeof dspAdmin === 'undefined') return;

    var ajaxUrl = dspAdmin.ajaxUrl;
    var nonce = dspAdmin.nonce;

    function toast(msg, isError) {
        if (typeof wp !== 'undefined' && wp.a11y && wp.a11y.speak) {
            wp.a11y.speak(msg);
        }
        var $notice = $('<div class="notice notice-' + (isError ? 'error' : 'success') + ' is-dismissible"><p></p></div>');
        $notice.find('p').text(msg);
        $('.dsp-admin').first().prepend($notice);
        setTimeout(function() { $notice.fadeOut(function() { $(this).remove(); }); }, 4500);
    }

    function post(action, data) {
        data = data || {};
        data.action = action;
        data.nonce = nonce;
        return $.post(ajaxUrl, data);
    }

    // Staff reply (submit button — works with keyboard + click).
    $(document).on('submit', '.dsp-reply-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('.dsp-btn-reply');
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            success: function(res) {
                if (res && res.success) {
                    toast(res.data.message || 'Saved.');
                    location.reload();
                } else {
                    toast((res && res.data && res.data.message) || 'Failed.', true);
                }
            },
            error: function() { toast('Request failed.', true); },
            complete: function() { $btn.prop('disabled', false); }
        });
    });

    // Status-only update.
    $(document).on('click', '.dsp-btn-status', function() {
        var $form = $(this).closest('.dsp-reply-form');
        var ticketId = $form.data('ticket-id');
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true);

        post('dsp_status', {
            ticket_id: ticketId,
            status: $form.find('#dsp-status-select').val(),
            note: $form.find('input[name="note"]').val()
        })
            .done(function(res) {
                if (res && res.success) {
                    toast(res.data.message || 'Saved.');
                    location.reload();
                } else {
                    toast((res && res.data && res.data.message) || 'Failed.', true);
                }
            })
            .fail(function() { toast('Request failed.', true); })
            .always(function() { $btn.prop('disabled', false); });
    });

    // Legacy cleanup.
    $(document).on('click', '#dsp-cleanup-legacy', function() {
        if (!window.confirm(dspAdmin.confirmCleanup)) return;
        var $btn = $(this).prop('disabled', true);
        post('dsp_cleanup_legacy', {})
            .done(function(res) {
                if (res && res.success) {
                    toast(res.data.message || 'Done.');
                    location.reload();
                } else {
                    toast((res && res.data && res.data.message) || 'Failed.', true);
                }
            })
            .fail(function() { toast('Request failed.', true); })
            .always(function() { $btn.prop('disabled', false); });
    });

    // Canned replies: load list, insert with variables replaced server-side.
    function loadCanned($select, ticketId, done) {
        post('dsp_canned_list', {}).done(function(res) {
            if (res && res.success) {
                $select.empty().append($('<option>').val('').text('— Insert saved reply —'));
                $.each(res.data.canned, function(i, c) {
                    $select.append($('<option>').val(c.id).text('[' + c.category + '] ' + c.title));
                });
                if (done) done();
            }
        });
    }
    $('.dsp-canned-select').each(function() {
        var $sel = $(this);
        loadCanned($sel, $sel.data('ticket-id'));
    });
    $(document).on('click', '.dsp-canned-insert', function() {
        var $btn = $(this);
        var $wrap = $btn.closest('.dsp-canned-row');
        var $sel = $wrap.find('.dsp-canned-select');
        var ticketId = $sel.data('ticket-id');
        if (!$sel.val()) { toast('Choose a saved reply first.', true); return; }
        $btn.prop('disabled', true);
        post('dsp_canned_get', { canned_id: $sel.val(), ticket_id: ticketId })
            .done(function(res) {
                if (res && res.success) {
                    var $ta = $btn.closest('.dsp-ticket-detail').find('textarea[name="message"]').first();
                    var cur = $ta.val();
                    $ta.val((cur ? cur + "\n\n" : '') + res.data.body).focus();
                    toast('Reply inserted.');
                } else {
                    toast((res && res.data && res.data.message) || 'Failed.', true);
                }
            })
            .fail(function() { toast('Request failed.', true); })
            .always(function() { $btn.prop('disabled', false); });
    });
})(jQuery);
