/* DigiStore KB — Edit Article pickers.
   Products + Related articles: grouped dropdown + Add.
   Media: live search dropdown (library too large to preload).
   No bulk search queries, no Select2 dependency. */
(function () {
  'use strict';

  var FIELD = { product: 'dkb[products][]', article: 'dkb[related][]', media: 'dkb[attachments][]' };
  var LINK_LABEL = { product: 'Edit', article: 'Edit', media: 'View' };

  function rowHtml(type, p) {
    return '<input type="hidden" name="' + FIELD[type] + '" value="' + p.id + '">' +
      '<strong>' + escapeHtml(p.title) + '</strong>' +
      (p.sub ? ' <small>· ' + escapeHtml(p.sub) + '</small>' : '') +
      '<span class="dkb-prod-actions"><a href="' + encodeURI(p.url) + '" target="_blank">' +
      LINK_LABEL[type] + '</a> <button type="button" class="button-link dkb-picker-remove">Remove</button></span>';
  }

  document.querySelectorAll('.dkb-picker').forEach(function (box) {
    var type = box.getAttribute('data-picker');
    var list = box.querySelector('.dkb-picker-list');
    if (!list || !FIELD[type]) return;

    /* ---- Dropdown mode (products, articles) ---- */
    var select = box.querySelector('.dkb-picker-select');
    var addBtn = box.querySelector('.dkb-picker-add');
    if (select && addBtn) {
      addBtn.addEventListener('click', function () {
        var opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;
        if (list.querySelector('li[data-id="' + opt.value + '"]')) return;
        var item = document.createElement('li');
        item.setAttribute('data-id', opt.value);
        item.setAttribute('data-group', opt.getAttribute('data-group') || '');
        item.setAttribute('data-title', opt.text);
        item.setAttribute('data-url', opt.getAttribute('data-url') || '#');
        var sub = opt.getAttribute('data-sub') || '';
        item.innerHTML = rowHtml(type, { id: opt.value, title: opt.text, sub: sub, url: opt.getAttribute('data-url') || '#' });
        list.appendChild(item);
        opt.remove();
        select.selectedIndex = 0;
      });

      list.addEventListener('click', function (e) {
        var btn = e.target.closest('.dkb-picker-remove');
        if (!btn) return;
        var li = btn.closest('li');
        restoreOption(select, li);
        li.remove();
      });
      return;
    }

    /* ---- Live-search mode (media) ---- */
    var exclude = box.getAttribute('data-exclude') || '0';
    var search = box.querySelector('.dkb-picker-search');
    var results = box.querySelector('.dkb-picker-results');
    if (!search || !results) return;
    var t = null;

    function runSearch() {
      var q = search.value.trim();
      if (q.length < 2) { results.hidden = true; results.innerHTML = ''; return; }
      var url = ajaxurl + '?action=dkb_admin_search&nonce=' + encodeURIComponent(dkbAdmin.nonce) +
        '&type=' + encodeURIComponent(type) + '&exclude=' + encodeURIComponent(exclude) +
        '&q=' + encodeURIComponent(q);
      fetch(url, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          results.innerHTML = '';
          var rows = (j.success && j.data.results) ? j.data.results : [];
          if (!rows.length) {
            results.innerHTML = '<li class="muted">Nothing found.</li>';
          } else {
            rows.forEach(function (p) {
              if (list.querySelector('li[data-id="' + p.id + '"]')) return;
              var li = document.createElement('li');
              li.innerHTML = '<button type="button" class="button-link" data-add="' + p.id + '"><strong>' +
                escapeHtml(p.title) + '</strong>' + (p.sub ? ' <small>· ' + escapeHtml(p.sub) + '</small>' : '') + '</button>';
              li.querySelector('[data-add]').addEventListener('click', function () {
                var item = document.createElement('li');
                item.setAttribute('data-id', p.id);
                item.innerHTML = rowHtml(type, p);
                list.appendChild(item);
                search.value = '';
                results.hidden = true;
                results.innerHTML = '';
                search.focus();
              });
              results.appendChild(li);
            });
          }
          results.hidden = false;
        });
    }

    search.addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(runSearch, 280);
    });

    list.addEventListener('click', function (e) {
      var btn = e.target.closest('.dkb-picker-remove');
      if (btn) btn.closest('li').remove();
    });

    document.addEventListener('click', function (e) {
      if (!box.contains(e.target)) { results.hidden = true; }
    });
  });

  function restoreOption(select, li) {
    var id = li.getAttribute('data-id');
    if (!id || select.querySelector('option[value="' + id + '"]')) return;
    var opt = document.createElement('option');
    opt.value = id;
    opt.textContent = li.getAttribute('data-title') || ('#' + id);
    var strong = li.querySelector('strong');
    if (strong && !li.getAttribute('data-title')) opt.textContent = strong.textContent;
    var small = li.querySelector('small');
    opt.setAttribute('data-sub', small ? small.textContent.replace(/^ · /, '') : '');
    opt.setAttribute('data-url', li.getAttribute('data-url') || '#');
    var group = li.getAttribute('data-group') || '';
    opt.setAttribute('data-group', group);
    if (group) {
      var og = null;
      select.querySelectorAll('optgroup').forEach(function (g) {
        if (g.label === group) og = g;
      });
      if (og) { og.appendChild(opt); return; }
      og = document.createElement('optgroup');
      og.label = group;
      og.appendChild(opt);
      select.appendChild(og);
      return;
    }
    select.appendChild(opt);
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
})();
