/* DigiStore Notification Center — bell dropdown, panel actions, badge polling */
(function() {
    'use strict';
    function post(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', (window.dsnCenter && dsnCenter.nonce) || '');
        Object.keys(data || {}).forEach(function(k) {
            if (data[k] !== undefined && data[k] !== null) fd.append(k, data[k]);
        });
        return fetch((window.dsnCenter && dsnCenter.ajaxUrl) || '/wp-admin/admin-ajax.php', {
            method: 'POST', body: fd, credentials: 'same-origin'
        }).then(function(r) { return r.json(); });
    }
    function setBadge(n) {
        var existing = document.querySelectorAll('#dsnCount');
        if (n > 0) {
            var label = n > 99 ? '99+' : String(n);
            if (existing.length) {
                existing.forEach(function(el) { el.textContent = label; el.style.display = ''; });
            } else {
                var bellBtn = document.getElementById('dsnBell');
                if (bellBtn) {
                    var badge = document.createElement('span');
                    badge.className = 'badge-dot';
                    badge.id = 'dsnCount';
                    badge.textContent = label;
                    bellBtn.appendChild(badge);
                }
            }
        } else {
            existing.forEach(function(el) { el.remove(); });
        }
    }
    /* Bell dropdown */
    var wrap = document.getElementById('dsnBellWrap');
    var bell = document.getElementById('dsnBell');
    if (wrap && bell) {
        bell.addEventListener('click', function(e) {
            e.stopPropagation();
            var open = wrap.classList.toggle('open');
            bell.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.getElementById('dsnDrop').setAttribute('aria-hidden', open ? 'false' : 'true');
        });
        document.addEventListener('click', function(e) {
            if (!wrap.contains(e.target)) { wrap.classList.remove('open'); bell.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') wrap.classList.remove('open');
        });
        /* Clicking a dropdown item marks it read (badge updates; navigation continues). */
        var list = document.getElementById('dsnDropList');
        if (list) list.addEventListener('click', function(e) {
            var a = e.target.closest('a[data-note]');
            if (!a || !a.classList.contains('unread')) return;
            var id = a.dataset.note;
            post('dsn_read', { note_id: id }).then(function(res) {
                if (res && res.success) { a.classList.remove('unread'); setBadge(res.data.unread); }
            });
        });
    }
    function readAll() {
        post('dsn_read_all', {}).then(function(res) {
            if (res && res.success) {
                setBadge(0);
                document.querySelectorAll('.dsn-item.unread, .dsn-drop-item.unread').forEach(function(el) { el.classList.remove('unread'); });
                var btns = document.querySelectorAll('.dsn-read');
                btns.forEach(function(b) { b.remove(); });
            }
        });
    }
    var ra = document.getElementById('dsnReadAll');
    if (ra) ra.addEventListener('click', readAll);
    var rap = document.getElementById('dsnReadAllPage');
    if (rap) rap.addEventListener('click', readAll);
    /* Panel actions */
    var panel = document.querySelector('.dsn .dsn-list, .dsn');
    if (panel) {
        panel.addEventListener('click', function(e) {
            var read = e.target.closest('.dsn-read');
            var del = e.target.closest('.dsn-del');
            if (read) {
                post('dsn_read', { note_id: read.dataset.note }).then(function(res) {
                    if (res && res.success) {
                        var li = read.closest('.dsn-item');
                        if (li) li.classList.remove('unread');
                        read.remove(); setBadge(res.data.unread);
                    }
                });
            } else if (del) {
                var li = del.closest('.dsn-item');
                post('dsn_delete', { note_id: del.dataset.note }).then(function(res) {
                    if (res && res.success && li) { li.remove(); setBadge(res.data.unread); }
                });
            }
        });
        var prefs = document.getElementById('dsnPrefsForm');
        if (prefs) prefs.addEventListener('submit', function(e) {
            e.preventDefault();
            /* Send prefs via FormData to preserve checkboxes. */
            var fd = new FormData(prefs);
            fd.append('action', 'dsn_prefs');
            fd.append('nonce', (window.dsnCenter && dsnCenter.nonce) || '');
            fetch((window.dsnCenter && dsnCenter.ajaxUrl) || '/wp-admin/admin-ajax.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function() { location.reload(); });
        });
    }
    /* Lightweight badge polling. */
    var secs = (window.dsnCenter && parseInt(window.dsnCenter.pollSecs, 10)) || 120;
    if (secs >= 60 && document.getElementById('dsnBell')) {
        setInterval(function() {
            if (document.hidden) return;
            post('dsn_count', {}).then(function(res) {
                if (res && res.success && typeof res.data.unread !== 'undefined') {
                    var n = parseInt(res.data.unread, 10) || 0;
                    setBadge(n);
                }
            });
        }, secs * 1000);
    }
})();
