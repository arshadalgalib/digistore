/* DigiStore KB — agent article-link inserter (Tickets admin reply form). */
(function () {
  'use strict';
  document.querySelectorAll('.dsp-reply-form').forEach(function (form) {
    var anchor = form.querySelector('.dsp-canned-row');
    if (!anchor || form.dataset.dkbAgent) return;
    form.dataset.dkbAgent = '1';
    var row = document.createElement('div');
    row.className = 'dsp-canned-row dkb-agent-row';
    row.innerHTML = '<input type="search" class="dkb-agent-q" placeholder="Search documentation…" aria-label="Search documentation" style="flex:1;min-width:180px">' +
      '<select class="dkb-agent-pick" aria-label="Article"><option value="">— Pick article —</option></select>' +
      '<button type="button" class="button dkb-agent-go">Insert link</button>';
    anchor.after(row);
    var q = row.querySelector('.dkb-agent-q');
    var pick = row.querySelector('.dkb-agent-pick');
    var go = row.querySelector('.dkb-agent-go');
    var t = null;
    q.addEventListener('input', function () {
      clearTimeout(t);
      var v = q.value.trim();
      if (v.length < 2) return;
      t = setTimeout(function () {
        fetch(dkbAgent.ajaxUrl + '?action=dkb_ticket_suggest&nonce=' + encodeURIComponent(dkbAgent.nonce) + '&text=' + encodeURIComponent(v), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            pick.innerHTML = '<option value="">— Pick article —</option>';
            (j.data.results || []).forEach(function (a) {
              var o = document.createElement('option');
              o.value = a.url;
              o.textContent = a.title;
              pick.appendChild(o);
            });
          });
      }, 300);
    });
    go.addEventListener('click', function () {
      if (!pick.value) return;
      var ta = form.querySelector('textarea[name=message]');
      var link = pick.options[pick.selectedIndex].text + ': ' + pick.value;
      ta.value = (ta.value ? ta.value.replace(/\s+$/, '') + '\n\n' : '') + link + '\n';
      ta.focus();
    });
  });
})();
