/* DigiStore Advanced Wishlist — collections, compare, share, alerts */
(function() {
    'use strict';
    var grid = document.getElementById('accWishGrid');
    if (!grid) return;
    var cfg = window.dswData || {};
    var ajaxUrl = cfg.ajaxUrl || (window.digistoreData && window.digistoreData.ajaxUrl) || '/wp-admin/admin-ajax.php';
    var nonce = cfg.nonce || '';
    var DATA = { cols: [], enrich: {} };
    var activeCol = 'all';
    var compare = [];
    try { compare = JSON.parse(sessionStorage.getItem('dsw_compare') || '[]'); } catch (e) { compare = []; }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function safeUrl(u) {
        var s = String(u || '').trim();
        return /^(?:https?:\/\/|\/)/i.test(s) ? s : '#';
    }
    function post(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', nonce);
        Object.keys(data || {}).forEach(function(k) { fd.append(k, data[k]); });
        return fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function(r) { return r.json(); });
    }
    function toast(msg) {
        if (window.digistoreToast) window.digistoreToast(msg, 'fa-heart');
    }

    function refresh() {
        if (!nonce) return;
        post('dsw_data', {})
            .then(function(res) {
                if (!res || !res.success) return;
                DATA = res.data;
                nonce = res.data.nonce || nonce;
                renderToolbar();
                applyFilter();
                enrichCardsReset();
                renderCompare();
            })
            .catch(function() {});
    }

    function renderToolbar() {
        var bar = document.getElementById('dswToolbar');
        if (!bar) return;
        bar.innerHTML = '';
        function tab(id, label, count) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'dsw-tab' + (activeCol === id ? ' active' : '');
            b.textContent = label + (typeof count === 'number' ? ' (' + count + ')' : '');
            b.addEventListener('click', function() { activeCol = id; renderToolbar(); applyFilter(); });
            bar.appendChild(b);
        }
        var total = 0;
        (DATA.cols || []).forEach(function(c) { total += c.count; });
        tab('all', 'All', total);
        (DATA.cols || []).forEach(function(c) { tab(c.id, c.name, c.count); });
        var add = document.createElement('button');
        add.type = 'button'; add.className = 'dsw-tab dsw-add';
        add.textContent = '+ Collection';
        add.addEventListener('click', function() {
            var name = window.prompt('Collection name:');
            if (!name) return;
            post('dsw_col', { op: 'create', name: name }).then(function(res) {
                if (res && res.success) { toast('Collection created'); refresh(); }
            });
        });
        bar.appendChild(add);
        /* Manage active collection: rename / share / delete. */
        if (activeCol !== 'all') {
            var col = (DATA.cols || []).filter(function(c) { return c.id === activeCol; })[0];
            if (col) {
                var mgr = document.createElement('span');
                mgr.className = 'dsw-mgr';
                mgr.innerHTML = '<button type="button" data-m="rename">Rename</button>' +
                    '<button type="button" data-m="share">' + (col.public ? 'Copy share link' : 'Share') + '</button>' +
                    (col.id !== 'default' ? '<button type="button" data-m="delete">Delete</button>' : '');
                mgr.addEventListener('click', function(e) {
                    var m = e.target.closest('button');
                    if (!m) return;
                    if (m.dataset.m === 'rename') {
                        var n = window.prompt('Rename collection:', col.name);
                        if (n) post('dsw_col', { op: 'rename', col: col.id, name: n }).then(refresh);
                    } else if (m.dataset.m === 'share') {
                        if (col.public && col.url) {
                            if (navigator.clipboard) navigator.clipboard.writeText(col.url);
                            toast('Share link copied');
                        } else {
                            post('dsw_col', { op: 'share', col: col.id, on: '1' }).then(function(res) {
                                if (res && res.success && res.data.url) {
                                    if (navigator.clipboard) navigator.clipboard.writeText(res.data.url);
                                    toast('Share link copied'); refresh();
                                }
                            });
                        }
                    } else if (m.dataset.m === 'delete') {
                        if (window.confirm('Delete this collection? Items move to Wishlist.')) {
                            post('dsw_col', { op: 'delete', col: col.id }).then(function() { activeCol = 'all'; refresh(); });
                        }
                    }
                });
                bar.appendChild(mgr);
            }
        }
    }

    function applyFilter() {
        var cards = grid.querySelectorAll('.wcard');
        var ids = null;
        if (activeCol !== 'all') {
            var col = (DATA.cols || []).filter(function(c) { return c.id === activeCol; })[0];
            ids = col ? col.ids.map(String) : [];
        }
        cards.forEach(function(card) {
            var pid = String(card.dataset.pid || '');
            card.style.display = (!ids || ids.indexOf(pid) !== -1) ? '' : 'none';
        });
        var empty = document.getElementById('accWishEmpty');
        var visible = Array.prototype.filter.call(cards, function(c) { return c.style.display !== 'none'; }).length;
        if (empty) empty.style.display = (cards.length && !visible) ? 'none' : '';
    }

    function enrichCards() {
        grid.querySelectorAll('.wcard').forEach(function(card) {
            var pid = String(card.dataset.pid || '');
            var e = DATA.enrich && DATA.enrich[pid];
            if (!e || card.dataset.dsw) return;
            card.dataset.dsw = '1';
            var ft = card.querySelector('.wcard__ft') || card;
            var badges = document.createElement('div');
            badges.className = 'dsw-badges';
            var html = '';
            if (e.sale) html += '<span class="dsw-b sale">Sale</span>';
            if (Number(e.dropPct) > 0) html += '<span class="dsw-b drop">-' + esc(Number(e.dropPct)) + '%</span>';
            if (!e.stock) html += '<span class="dsw-b oos">Out of stock</span>';
            if (e.version) html += '<span class="dsw-b ver">v' + esc(e.version) + '</span>';
            if (Number(e.rating) > 0) html += '<span class="dsw-b rate">★ ' + esc(Number(e.rating).toFixed(1)) + '</span>';
            badges.innerHTML = html;
            var bd = card.querySelector('.wcard__bd');
            if (bd) bd.prepend(badges);
            /* Compare toggle + move-to-cart + move-to-collection. */
            var row = document.createElement('div');
            row.className = 'dsw-row';
            var cmp = document.createElement('button');
            cmp.type = 'button'; cmp.className = 'btn btn--ghost btn--xs dsw-cmp';
            cmp.textContent = compare.indexOf(pid) !== -1 ? '✓ Compare' : 'Compare';
            cmp.addEventListener('click', function() { toggleCompare(pid); });
            row.appendChild(cmp);
            if (e.addUrl) {
                var add = document.createElement('a');
                add.className = 'btn btn--soft btn--xs';
                add.href = safeUrl(e.addUrl);
                add.innerHTML = '<i class="fa-solid fa-cart-plus"></i> Cart';
                row.appendChild(add);
            }
            if ((DATA.cols || []).length > 1) {
                var sel = document.createElement('select');
                sel.className = 'dsw-move';
                sel.setAttribute('aria-label', 'Move to collection');
                var ph = document.createElement('option');
                ph.value = '';
                ph.textContent = 'Move to…';
                sel.appendChild(ph);
                DATA.cols.forEach(function(c) {
                    var o = document.createElement('option');
                    o.value = c.id;
                    o.textContent = '→ ' + c.name;
                    sel.appendChild(o);
                });
                sel.addEventListener('change', function() {
                    if (!sel.value) return;
                    post('dsw_move', { product_id: pid, from: '', to: sel.value }).then(function() { toast('Moved'); refresh(); });
                });
                row.appendChild(sel);
            }
            ft.appendChild(row);
        });
    }

    function toggleCompare(pid) {
        var i = compare.indexOf(pid);
        if (i !== -1) compare.splice(i, 1);
        else {
            if (compare.length >= 3) { toast('Compare up to 3 products'); return; }
            compare.push(pid);
        }
        try { sessionStorage.setItem('dsw_compare', JSON.stringify(compare)); } catch (e) {}
        enrichCardsReset();
        renderCompare();
    }
    function enrichCardsReset() {
        grid.querySelectorAll('.wcard').forEach(function(card) {
            delete card.dataset.dsw;
            var b = card.querySelector('.dsw-badges'); if (b) b.remove();
            var r = card.querySelector('.dsw-row'); if (r) r.remove();
        });
        enrichCards();
    }
    function renderCompare() {
        var box = document.getElementById('dswCompare');
        if (!box) return;
        box.innerHTML = '';
        if (!compare.length) return;
        var table = '<table class="dsw-cmp-table"><thead><tr><th></th>';
        compare.forEach(function(pid) {
            var e = (DATA.enrich && DATA.enrich[pid]) || { title: pid };
            table += '<th>' + esc(e.title || pid) + ' <button type="button" data-cmp-rm="' + esc(pid) + '">×</button></th>';
        });
        table += '</tr></thead><tbody>';
        function row(label, fn) {
            table += '<tr><td>' + esc(label) + '</td>';
            compare.forEach(function(pid) { table += '<td>' + fn((DATA.enrich && DATA.enrich[pid]) || {}, pid) + '</td>'; });
            table += '</tr>';
        }
        row('Image', function(e) { return e.img ? '<img src="' + esc(safeUrl(e.img)) + '" alt="" loading="lazy" style="width:80px;border-radius:8px">' : ''; });
        row('Price', function(e) { return e.priceHtml || '—'; });
        row('Rating', function(e) { return Number(e.rating) > 0 ? '★ ' + esc(Number(e.rating).toFixed(1)) + ' (' + esc(e.reviews || 0) + ')' : '—'; });
        row('Stock', function(e) { return e.stock ? 'In stock' : 'Out of stock'; });
        row('Version', function(e) { return e.version ? 'v' + esc(e.version) : '—'; });
        row('Category', function(e) { return e.cat ? esc(e.cat) : '—'; });
        row('Link', function(e) { return '<a class="btn btn--brand btn--xs" href="' + esc(safeUrl(e.url)) + '">View</a>'; });
        table += '</tbody></table>';
        box.innerHTML = '<h3>Compare (' + esc(compare.length) + '/3)</h3>' + table;
        box.querySelectorAll('[data-cmp-rm]').forEach(function(b) {
            b.addEventListener('click', function() { toggleCompare(b.dataset.cmpRm); });
        });
    }

    /* Sync [data-wish] toggles into collections (logged-in users). */
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-wish]');
        if (!btn || !nonce) return;
        setTimeout(function() {
            var id = String(btn.dataset.wish || '');
            var on = btn.querySelector('i.fa-solid');
            if (on) post('dsw_add', { product_id: id, col: 'default' }).then(refresh);
            else post('dsw_remove', { product_id: id }).then(refresh);
        }, 50);
    });

    /* Wait for the account grid to render, then enhance. */
    var tries = 0;
    var timer = setInterval(function() {
        tries++;
        if (grid.querySelector('.wcard') || tries > 20) { clearInterval(timer); refresh(); }
    }, 250);
})();
