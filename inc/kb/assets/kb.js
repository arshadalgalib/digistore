/* DigiStore KB frontend: live suggest, feedback, drawer, TOC highlight, copy-code, back-to-top. */
(function () {
  'use strict';
  var D = window.dkbData || { ajaxUrl: '', nonce: '', strings: {} };
  function $(s, c) { return (c || document).querySelector(s); }
  function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

  /* Live search suggest */
  $all('.dkb-search').forEach(function (box) {
    var input = $('.dkb-search__input', box);
    var list = $('.dkb-search__suggest', box);
    var btn = $('.dkb-search__btn', box);
    var t = null;
    function go() {
      var q = input.value.trim();
      if (q) window.location.href = boxArchive() + (boxArchive().indexOf('?') > -1 ? '&' : '?') + 'dkb_s=' + encodeURIComponent(q);
    }
    function boxArchive() { return (D.archiveUrl || window.location.pathname); }
    function render(rows, allUrl) {
      list.innerHTML = '';
      if (!rows.length) {
        var li = document.createElement('li');
        li.innerHTML = '<a href="#" class="muted">' + (D.strings.noResults || 'No results') + '</a>';
        list.appendChild(li);
      }
      rows.forEach(function (r) {
        var li = document.createElement('li');
        li.setAttribute('role', 'option');
        var a = document.createElement('a');
        a.href = r.url;
        var cat = r.category ? '<span class="s-cat">' + escapeHtml(r.category) + '</span>' : '';
        a.innerHTML = '<strong>' + cat + escapeHtml(r.title) + '</strong><span class="s-ex">' + escapeHtml(r.excerpt || '') + '</span>';
        li.appendChild(a);
        list.appendChild(li);
      });
      var view = document.createElement('li');
      var viewLink = document.createElement('a');
      viewLink.href = allUrl || boxArchive();
      var viewStrong = document.createElement('strong');
      viewStrong.textContent = (D.strings.viewAll || 'View all results') + ' \u2192';
      viewLink.appendChild(viewStrong);
      view.appendChild(viewLink);
      list.appendChild(view);
      list.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }
    input.addEventListener('input', function () {
      clearTimeout(t);
      var q = input.value.trim();
      if (q.length < 2) { list.hidden = true; input.setAttribute('aria-expanded', 'false'); return; }
      t = setTimeout(function () {
        var pid = box.getAttribute('data-product') || 0;
        fetch(D.ajaxUrl + '?action=dkb_suggest&nonce=' + encodeURIComponent(D.nonce) + '&q=' + encodeURIComponent(q) + '&product_id=' + encodeURIComponent(pid), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (j) { if (j.success) render(j.data.results || [], j.data.archiveUrl); })
          .catch(function () {});
      }, 280);
    });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); go(); } if (e.key === 'Escape') { list.hidden = true; } });
    if (btn) btn.addEventListener('click', go);
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) { list.hidden = true; } });
  });

  function escapeHtml(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* Feedback */
  $all('.dkb-feedback').forEach(function (fb) {
    var article = fb.getAttribute('data-article');
    var more = $('.dkb-feedback__more', fb);
    var thanks = $('.dkb-feedback__thanks', fb);
    var vote = null;
    $all('[data-vote]', fb).forEach(function (b) {
      b.addEventListener('click', function () {
        vote = b.getAttribute('data-vote');
        more.hidden = false;
        send();
      });
    });
    var sendBtn = $('.dkb-feedback__send', fb);
    if (sendBtn) sendBtn.addEventListener('click', send);
    function send() {
      var fd = new FormData();
      fd.append('action', 'dkb_feedback');
      fd.append('nonce', D.nonce);
      fd.append('article_id', article);
      fd.append('helpful', vote || 'yes');
      fd.append('reason', $('.dkb-feedback__reason', fb).value);
      fd.append('comment', $('.dkb-feedback__comment', fb).value);
      fetch(D.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.success) {
            $('.dkb-fb-yes', fb).textContent = j.data.yes;
            $('.dkb-fb-no', fb).textContent = j.data.no;
            thanks.textContent = j.data.message || D.strings.thanks;
            more.hidden = true;
          }
        });
    }
  });

  /* Mobile drawer */
  $all('.dkb-drawer-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var side = btn.parentElement.querySelector('.dkb-sidebar') || btn.nextElementSibling;
      if (side && side.classList.contains('dkb-sidebar')) {
        var open = side.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
    });
  });

  /* Copy-code buttons */
  if (document.body.classList.contains('single') || $('.dkb-article__body')) {
    $all('.dkb-article__body pre').forEach(function (pre) {
      if (pre.querySelector('.dkb-copy')) return;
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'dkb-copy'; b.textContent = 'Copy';
      b.addEventListener('click', function () {
        var code = pre.innerText.replace(/^Copy\n/, '');
        (navigator.clipboard ? navigator.clipboard.writeText(code) : Promise.reject()).then(function () {
          b.textContent = D.strings.copied || 'Copied!';
          setTimeout(function () { b.textContent = 'Copy'; }, 1500);
        });
      });
      pre.style.position = 'relative';
      pre.appendChild(b);
    });
  }

  /* Docs Pro: mobile nav drawer */
  $all('.kbp-drawer-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var open = document.body.classList.toggle('kbp-nav-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  $all('.kbp-scrim').forEach(function (scrim) {
    scrim.addEventListener('click', function () { document.body.classList.remove('kbp-nav-open'); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.body.classList.remove('kbp-nav-open');
  });

  /* Back to top */
  var top = $('.dkb-top');
  if (top) {
    window.addEventListener('scroll', function () { top.hidden = window.scrollY < 600; }, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* Reading progress */
  var prog = $('.dkb-progress span');
  var article = $('.dkb-article__body');
  if (prog && article) {
    var onScroll = function () {
      var r = article.getBoundingClientRect();
      var total = r.height - window.innerHeight + r.top;
      var done = Math.min(1, Math.max(0, (window.scrollY - (r.top + window.scrollY) + window.innerHeight * 0.3) / Math.max(1, r.height)));
      prog.style.width = (done * 100).toFixed(1) + '%';
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* Heading anchor links */
  $all('.dkb-article__body h2[id], .dkb-article__body h3[id]').forEach(function (h) {
    var a = document.createElement('a');
    a.href = '#' + h.id;
    a.className = 'dkb-anchor';
    a.setAttribute('aria-hidden', 'true');
    a.textContent = '#';
    h.appendChild(a);
  });

  /* TOC collapse for long lists */
  $all('.dkb-side-toc .dkb-toc, .dkb-toc-mobile .dkb-toc').forEach(function (toc) {
    var top = toc.querySelector(':scope > ol');
    var items = top ? Array.prototype.slice.call(top.children) : [];
    if (items.length <= 9 || toc.querySelector('.dkb-toc-toggle')) return;
    toc.classList.add('dkb-toc--collapsed');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'dkb-toc-toggle';
    btn.textContent = '+' + (items.length - 8) + ' more';
    btn.addEventListener('click', function () {
      var collapsed = toc.classList.toggle('dkb-toc--collapsed');
      btn.textContent = collapsed ? '+' + (items.length - 8) + ' more' : 'Show less';
    });
    toc.appendChild(btn);
  });

  /* Share: copy link */
  $all('.dkb-share__copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var done = function () {
        var old = btn.innerHTML;
        btn.innerHTML = '✓ Copied';
        setTimeout(function () { btn.innerHTML = old; }, 1500);
      };
      if (navigator.clipboard) navigator.clipboard.writeText(window.location.href).then(done).catch(done);
      else done();
    });
  });
  /* TOC scroll-spy */
  var tocLinks = $all('.dkb-side-toc .dkb-toc a[href^="#"]');
  var spyTargets = tocLinks.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); }).filter(Boolean);
  if (tocLinks.length && spyTargets.length && 'IntersectionObserver' in window) {
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          tocLinks.forEach(function (a) { a.classList.toggle('active', a.getAttribute('href') === '#' + en.target.id); });
        }
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    spyTargets.forEach(function (t) { spy.observe(t); });
  }
})();
