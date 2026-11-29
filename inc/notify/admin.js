/* DigiStore custom notifications — admin UI */
(function($) {
    'use strict';
    if (typeof dscAdmin === 'undefined') return;
    var form = $('#dscForm');
    if (!form.length) return;

    /* Target rows per mode. */
    var mode = $('#dscMode');
    function syncRows() {
        var m = mode.val();
        $('.dsc-tg').each(function() {
            var show = $(this).data('m').split(' ').indexOf(m) !== -1;
            $(this).toggle(show);
        });
        count();
    }
    mode.on('change', syncRows);

    function spec() {
        var s = { mode: mode.val() };
        if (s.mode === 'selected') {
            s.user_ids = [];
            $('#dscPicked .dsc-pill').each(function() { s.user_ids.push($(this).data('id')); });
        } else if (s.mode === 'role') s.role = form.find('[name="spec[role]"]').val();
        else if (s.mode === 'product' || s.mode === 'purchased') s.product_id = form.find('[name="spec[product_id]"]').val();
        else if (s.mode === 'order_status') s.order_status = form.find('[name="spec[order_status]"]').val();
        else if (s.mode === 'plan') s.plan = form.find('[name="spec[plan]"]').val();
        return s;
    }
    var countTimer;
    function count() {
        clearTimeout(countTimer);
        countTimer = setTimeout(function() {
            $.post(dscAdmin.ajaxUrl, { action: 'dsc_count', nonce: dscAdmin.nonce, spec: spec() }, function(res) {
                if (res && res.success) $('#dscCount').text(res.data.count + ' recipients (max ' + res.data.max + ')');
            });
        }, 300);
    }
    form.on('change', 'select,input', count);

    /* Customer search pills. */
    var search = $('#dscUserSearch'), hits = $('#dscUserHits'), picked = $('#dscPicked');
    var searchTimer;
    search.on('input', function() {
        clearTimeout(searchTimer);
        var q = search.val();
        if (q.length < 2) { hits.empty(); return; }
        searchTimer = setTimeout(function() {
            $.get(dscAdmin.ajaxUrl, { action: 'dsc_user_search', nonce: dscAdmin.nonce, s: q }, function(res) {
                hits.empty();
                if (res && res.success) {
                    $.each(res.data.users, function(i, u) {
                        if (picked.find('[data-id="' + u.id + '"]').length) return;
                        $('<button type="button" class="button button-small">').text(u.label).data('u', u)
                            .on('click', function() {
                                var user = $(this).data('u');
                                picked.append('<span class="dsc-pill" data-id="' + user.id + '">' + $('<div>').text(user.label).html() + ' <button type="button">×</button><input type="hidden" name="spec[user_ids][]" value="' + user.id + '"></span>');
                                $(this).remove(); count();
                            }).appendTo(hits);
                    });
                }
            });
        }, 250);
    });
    picked.on('click', 'button', function() { $(this).closest('.dsc-pill').remove(); count(); });

    /* Product search → single synced chip + hidden ID. */
    var pSearch = $('#dscProductSearch'), pHits = $('#dscProductHits'), pPicked = $('#dscProductPicked'), pId = $('#dscProductId');
    var pTimer;
    function setProduct(id, label) {
        pPicked.empty();
        if (id) {
            pPicked.append('<span class="dsc-pill dsc-product-pill" data-id="' + id + '">' + $('<div>').text(label).html() + ' <button type="button">×</button></span>');
        }
        pId.val(id || '');
        count();
    }
    pSearch.on('input', function() {
        clearTimeout(pTimer);
        var q = pSearch.val();
        if (q.length < 2) { pHits.empty(); return; }
        pTimer = setTimeout(function() {
            $.get(dscAdmin.ajaxUrl, { action: 'dsc_product_search', nonce: dscAdmin.nonce, s: q }, function(res) {
                pHits.empty();
                if (res && res.success) {
                    if (!res.data.products.length) pHits.append('<span class="description">No products found.</span>');
                    $.each(res.data.products, function(i, p) {
                        if (String(pId.val()) === String(p.id)) return;
                        $('<button type="button" class="button button-small">').text(p.label).data('p', p)
                            .on('click', function() {
                                var prod = $(this).data('p');
                                setProduct(prod.id, prod.label);
                                pHits.empty(); pSearch.val('');
                            }).appendTo(pHits);
                    });
                }
            });
        }, 250);
    });
    pPicked.on('click', 'button', function() { setProduct('', ''); });

    /* Op switching: send / schedule / test change the hidden op + submit. */
    function setOp(v) { $('#dscOp').val(v); }
    $('#dscSendBtn').on('click', function() {
        if (!window.confirm(dscAdmin.confirm + ' Send now?')) return;
        setOp('send'); form.submit();
    });
    $('#dscSchedBtn').on('click', function() {
        var when = form.find('[name="scheduled_at"]').val();
        if (!when) { alert('Choose a schedule date first.'); return; }
        setOp('schedule'); form.submit();
    });
    $('#dscTestBtn').on('click', function() { setOp('test'); form.submit(); });

    /* Live preview with sample variables. */
    $('#dscPreviewBtn').on('click', function() {
        var title = $('#dscTitle').val() || '(title)';
        var msg = $('#dscMsg').val() || '(message)';
        var sample = { customer_name: 'Jane Doe', product_name: 'Sample Plugin', product_version: '2.1.0', order_number: '1042', ticket_id: 'DS-0042', site_name: 'DigiStore' };
        $.each(sample, function(k, v) { title = title.split('{{' + k + '}}').join(v); msg = msg.split('{{' + k + '}}').join(v); });
        var cta = form.find('[name="cta"]').val() || 'View';
        var icon = form.find('[name="icon"]').val() || 'fa-solid fa-bell';
        $('#dscPreview').html('<div class="dsc-preview-card"><i class="' + $('<div>').text(icon).html() + '"></i><div><b>' + $('<div>').text(title).html() + '</b><p>' + $('<div>').text(msg).html() + '</p><span class="button button-small">' + $('<div>').text(cta).html() + '</span></div></div>');
    });

    syncRows();
})(jQuery);
