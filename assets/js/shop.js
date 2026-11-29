/**
 * DigiStore — Shop archive: real WooCommerce AJAX filtering/sort/pagination.
 * Works with server-rendered first paint; no hardcoded product arrays.
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const cfg = window.digistoreShop || {};
  if (!$('#dsGrid')) return;

  const ajax = cfg.ajaxUrl || window.digistoreData?.ajaxUrl || '/wp-admin/admin-ajax.php';
  const nonce = cfg.nonce || '';
  const grid = $('#dsGrid');
  const pager = $('[data-pager]');
  const chipsBox = $('[data-chips]');
  const results = $('[data-shop-results]');
  const toast = (m, i) => window.digistoreToast?.(m, i || 'fa-circle-check');

  const DEF = {
    q: '', cats: [], tags: [], attrs: {}, min: null, max: null,
    ratings: [], stock: '', sale: false,
    orderby: cfg.defaultSort || 'default',
    paged: 1, perpage: cfg.perpage || 12, view: cfg.view || 'grid',
  };
  let S = loadFromURL();

  function loadFromURL() {
    const u = new URL(location.href);
    const g = (k) => u.searchParams.get(k) || '';
    const list = (k) => (u.searchParams.get(k) || '').split(',').map(s => s.trim()).filter(Boolean);
    const attrs = {};
    (cfg.attrTaxes || []).forEach(t => {
      const v = list(t);
      if (v.length) attrs[t] = v;
    });
    const catsParam = u.searchParams.has('cat') ? list('cat') : (Array.isArray(cfg.initialCats) ? [...cfg.initialCats] : []);
    const tagsParam = (u.searchParams.has('tags') || u.searchParams.has('tag')) ? (list('tags').length ? list('tags') : list('tag')) : (Array.isArray(cfg.initialTags) ? [...cfg.initialTags] : []);
    return {
      q: g('s'), cats: catsParam, tags: tagsParam,
      attrs,
      min: g('min_price') !== '' ? parseFloat(g('min_price')) : null,
      max: g('max_price') !== '' ? parseFloat(g('max_price')) : null,
      ratings: list('rating').filter(r => ['5', '4', '3'].includes(r)),
      stock: ['instock', 'outofstock'].includes(g('stock')) ? g('stock') : '',
      sale: g('onsale') === '1',
      orderby: g('orderby') || DEF.orderby,
      paged: Math.max(1, parseInt(g('paged') || '1', 10) || 1),
      perpage: parseInt(g('perpage') || String(DEF.perpage), 10) || DEF.perpage,
      view: g('view') === 'list' ? 'list' : (cfg.view || 'grid'),
    };
  }

  function toParams() {
    const p = new URLSearchParams();
    if (S.q) p.set('s', S.q);
    if (S.cats.length) p.set('cat', S.cats.join(','));
    if (S.tags.length) p.set('tags', S.tags.join(','));
    Object.keys(S.attrs || {}).forEach(t => { if (S.attrs[t].length) p.set(t, S.attrs[t].join(',')); });
    if (S.min !== null && S.min !== '') p.set('min_price', S.min);
    if (S.max !== null && S.max !== '') p.set('max_price', S.max);
    if (S.ratings.length) p.set('rating', S.ratings.join(','));
    if (S.stock) p.set('stock', S.stock);
    if (S.sale) p.set('onsale', '1');
    if (S.orderby && S.orderby !== 'default') p.set('orderby', S.orderby);
    if (S.paged > 1) p.set('paged', S.paged);
    if (S.perpage !== DEF.perpage) p.set('perpage', S.perpage);
    if (S.view !== 'grid') p.set('view', S.view);
    return p;
  }

  function pushURL() {
    const base = location.pathname;
    const qs = toParams().toString();
    history.replaceState(null, '', base + (qs ? '?' + qs : ''));
  }

  /* ---------- accordions (delegated, works for both rails) ---------- */
  document.addEventListener('click', (e) => {
    const hd = e.target.closest('[data-acc]');
    if (hd) {
      e.preventDefault();
      const grp = hd.closest('.fgroup');
      if (grp) {
        const isOpen = grp.classList.toggle('open');
        hd.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      }
    }
  });

  /* ---------- pills ---------- */
  document.addEventListener('click', (e) => {
    const pill = e.target.closest('.catpill');
    if (!pill) return;
    e.preventDefault();
    const v = pill.dataset.cat;
    S.cats = (v === 'all') ? [] : [v];
    S.paged = 1;
    syncPills();
    try { pill.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior: 'smooth' }); } catch (err) {}
    fetchResults();
  });

  function syncPills() {
    $$('.catpill').forEach(p => {
      const v = p.dataset.cat;
      const on = (v === 'all' && !S.cats.length) || S.cats.includes(v);
      p.classList.toggle('on', on);
      p.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    // Keep rail checkboxes in sync without full rebuild.
    $$('[data-f="cat"]').forEach(cb => { cb.checked = S.cats.includes(cb.value); });
  }

  /* ---------- rail inputs (delegated across desktop + drawer) ---------- */
  let searchDeb;
  document.addEventListener('input', (e) => {
    if (e.target.matches('[data-shop-search]')) {
      clearTimeout(searchDeb);
      const val = e.target.value;
      searchDeb = setTimeout(() => {
        S.q = val.trim(); S.paged = 1;
        $$('[data-shop-search]').forEach(i => { if (i !== e.target) i.value = val; });
        fetchResults();
      }, 300);
    }
  });

  document.addEventListener('change', (e) => {
    const el = e.target;
    if (el.matches('[data-f="cat"]')) {
      const v = el.value;
      S.cats = el.checked ? [...new Set([...S.cats, v])] : S.cats.filter(x => x !== v);
      // Mirror to twin rail.
      $$(`[data-f="cat"][value="${CSS.escape(v)}"]`).forEach(cb => { cb.checked = el.checked; });
      S.paged = 1; syncPills(); fetchResults();
    } else if (el.matches('[data-f="rating"]')) {
      const v = el.value;
      S.ratings = el.checked ? [...new Set([...S.ratings, v])] : S.ratings.filter(x => x !== v);
      $$(`[data-f="rating"][value="${CSS.escape(v)}"]`).forEach(cb => { cb.checked = el.checked; });
      S.paged = 1; fetchResults();
    } else if (el.matches('[data-f="attr"]')) {
      const t = el.dataset.tax, v = el.value;
      const cur = new Set(S.attrs[t] || []);
      el.checked ? cur.add(v) : cur.delete(v);
      S.attrs[t] = [...cur];
      $$(`[data-f="attr"][data-tax="${CSS.escape(t)}"][value="${CSS.escape(v)}"]`).forEach(cb => { cb.checked = el.checked; });
      S.paged = 1; fetchResults();
    } else if (el.matches('[data-f="stock"]')) {
      S.stock = el.checked ? el.value : '';
      $$(`[data-f="stock"][value="${CSS.escape(S.stock)}"]`).forEach(rb => { rb.checked = true; });
      S.paged = 1; fetchResults();
    } else if (el.matches('[data-f="sale"]')) {
      S.sale = el.checked;
      $$(`[data-f="sale"]`).forEach(cb => { cb.checked = el.checked; });
      S.paged = 1; fetchResults();
    } else if (el.matches('[data-sort]')) {
      S.orderby = el.value; S.paged = 1; fetchResults();
    } else if (el.matches('[data-perpage]')) {
      S.perpage = parseInt(el.value, 10) || DEF.perpage; S.paged = 1; fetchResults();
    }
  });

  /* tags */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-tag]');
    if (!t) return;
    e.preventDefault();
    const v = t.dataset.tag;
    S.tags = S.tags.includes(v) ? S.tags.filter(x => x !== v) : [...S.tags, v];
    $$(`[data-tag="${CSS.escape(v)}"]`).forEach(b => b.classList.toggle('on', S.tags.includes(v)));
    S.paged = 1; fetchResults();
  });

  function syncPriceDOM(a, b) {
    $$('[data-slider]').forEach(sc => {
      const lo = parseFloat(sc.dataset.lo), hi = parseFloat(sc.dataset.hi);
      const va = (a !== null && a !== undefined) ? a : lo;
      const vb = (b !== null && b !== undefined) ? b : hi;
      const rMin = $('[data-rmin]', sc), rMax = $('[data-rmax]', sc);
      if (rMin) rMin.value = va;
      if (rMax) rMax.value = vb;
      const wrap = sc.closest('.prange');
      const pMin = wrap ? $('[data-pmin]', wrap) : null;
      const pMax = wrap ? $('[data-pmax]', wrap) : null;
      if (pMin) pMin.value = va;
      if (pMax) pMax.value = vb;
      paintSlider(sc);
    });
  }

  /* price sliders (per rail scope) */
  document.addEventListener('input', (e) => {
    const scope = e.target.closest('[data-slider]');
    if (!scope || (!e.target.matches('[data-rmin]') && !e.target.matches('[data-rmax]'))) return;
    const rMin = $('[data-rmin]', scope), rMax = $('[data-rmax]', scope);
    let a = parseFloat(rMin.value), b = parseFloat(rMax.value);
    if (a > b - 1) {
      if (document.activeElement === rMin) { rMin.value = a = b - 1; } else { rMax.value = b = a + 1; }
    }
    const wrap = scope.closest('.prange');
    if (wrap) {
      const pMin = $('[data-pmin]', wrap), pMax = $('[data-pmax]', wrap);
      if (pMin) pMin.value = a;
      if (pMax) pMax.value = b;
    }
    paintSlider(scope);
    clearTimeout(scope._t);
    scope._t = setTimeout(() => {
      S.min = parseFloat(rMin.value); S.max = parseFloat(rMax.value); S.paged = 1;
      syncPriceDOM(S.min, S.max);
      fetchResults();
    }, 350);
  });
  document.addEventListener('change', (e) => {
    if (e.target.matches('[data-pmin]') || e.target.matches('[data-pmax]')) {
      const wrap = e.target.closest('.prange');
      const scope = wrap?.querySelector('[data-slider]');
      if (!scope) return;
      const lo = parseFloat(scope.dataset.lo), hi = parseFloat(scope.dataset.hi);
      let a = Math.max(lo, Math.min(parseFloat($('[data-pmin]', wrap).value || lo), parseFloat($('[data-rmax]', scope).value) - 1));
      let b = Math.min(hi, Math.max(parseFloat($('[data-pmax]', wrap).value || hi), parseFloat($('[data-rmin]', scope).value) + 1));
      S.min = a; S.max = b; S.paged = 1;
      syncPriceDOM(a, b);
      fetchResults();
    }
  });
  function paintSlider(scope) {
    const lo = parseFloat(scope.dataset.lo), hi = parseFloat(scope.dataset.hi);
    const a = parseFloat($('[data-rmin]', scope).value), b = parseFloat($('[data-rmax]', scope).value);
    const fill = $('[data-fill]', scope);
    if (fill) {
      fill.style.left = ((a - lo) / (hi - lo) * 100) + '%';
      fill.style.width = ((b - a) / (hi - lo) * 100) + '%';
    }
  }
  $$('[data-slider]').forEach(paintSlider);

  /* view toggle */
  document.addEventListener('click', (e) => {
    const v = e.target.closest('[data-view]');
    if (!v) return;
    e.preventDefault();
    S.view = v.dataset.view;
    $$('[data-view]').forEach(b => b.classList.toggle('on', b === v || b.dataset.view === S.view));
    grid.classList.toggle('list-view', S.view === 'list');
    pushURL();
  });

  /* pager */
  document.addEventListener('click', (e) => {
    const pg = e.target.closest('[data-pg]');
    if (!pg || !pager.contains(pg)) return;
    e.preventDefault();
    if (pg.disabled) return;
    S.paged = Math.max(1, parseInt(pg.dataset.pg, 10) || 1);
    fetchResults(true);
  });

  /* chips + clear */
  function labelFor(kind, val) {
    if (kind === 'cat') return (cfg.catLabels || {})[val] || val;
    if (kind === 'tag') return '#' + val;
    if (kind === 'rating') return val + '★ & up';
    if (kind === 'attr') {
      for (const t of Object.keys(cfg.attrLabels || {})) {
        if ((cfg.attrLabels[t] || {})[val]) return cfg.attrLabels[t][val];
      }
      return val;
    }
    return val;
  }
  function renderChips() {
    if (!chipsBox) return;
    const out = [];
    const chip = (label, key) => {
      const wrap = document.createElement('span');
      wrap.className = 'achip';
      wrap.appendChild(document.createTextNode(String(label)));
      const button = document.createElement('button');
      button.type = 'button';
      button.dataset.chip = String(key);
      button.setAttribute('aria-label', 'Remove filter');
      const icon = document.createElement('i');
      icon.className = 'fa-solid fa-xmark';
      button.appendChild(icon);
      wrap.appendChild(button);
      return wrap;
    };
    if (S.q) out.push(chip(`“${S.q}”`, 'q'));
    S.cats.forEach(v => out.push(chip(labelFor('cat', v), 'cat:' + v)));
    if (S.min !== null || S.max !== null) out.push(chip(`${S.min ?? ''} – ${S.max ?? ''}`, 'price'));
    S.ratings.forEach(r => out.push(chip(labelFor('rating', r), 'rating:' + r)));
    Object.keys(S.attrs || {}).forEach(t => (S.attrs[t] || []).forEach(v => out.push(chip(labelFor('attr', v), 'attr:' + t + ':' + v))));
    if (S.stock) out.push(chip(S.stock === 'instock' ? 'In stock' : 'Out of stock', 'stock'));
    if (S.sale) out.push(chip('On sale', 'sale'));
    S.tags.forEach(t => out.push(chip(labelFor('tag', t), 'tag:' + t)));
    chipsBox.replaceChildren();
    if (out.length) {
      const label = document.createElement('span');
      label.className = 'lbl';
      label.textContent = 'Active:';
      chipsBox.appendChild(label);
      out.forEach(node => chipsBox.appendChild(node));
      const clear = document.createElement('button');
      clear.type = 'button';
      clear.className = 'clearall';
      clear.dataset.clearAll = '';
      const clearIcon = document.createElement('i');
      clearIcon.className = 'fa-solid fa-rotate-left';
      clear.appendChild(clearIcon);
      clear.appendChild(document.createTextNode(' Clear all'));
      chipsBox.appendChild(clear);
    }
    const n = out.length;
    $$('[data-fcount-badge]').forEach(b => { b.style.display = n ? 'inline-block' : 'none'; b.textContent = n; });
  }
  document.addEventListener('click', (e) => {
    const c = e.target.closest('[data-chip]');
    if (c) {
      const [k, ...rest] = c.dataset.chip.split(':');
      const v = rest.join(':');
      if (k === 'q') { S.q = ''; $$('[data-shop-search]').forEach(i => i.value = ''); }
      if (k === 'cat') { S.cats = S.cats.filter(x => x !== v); syncPills(); }
      if (k === 'price') { S.min = S.max = null; syncPriceDOM(null, null); }
      if (k === 'rating') { S.ratings = S.ratings.filter(x => x !== v); $$(`[data-f="rating"][value="${CSS.escape(v)}"]`).forEach(cb => cb.checked = false); }
      if (k === 'attr') { const t = rest[0], vv = rest.slice(1).join(':'); S.attrs[t] = (S.attrs[t] || []).filter(x => x !== vv); $$(`[data-f="attr"][data-tax="${CSS.escape(t)}"][value="${CSS.escape(vv)}"]`).forEach(cb => cb.checked = false); }
      if (k === 'stock') { S.stock = ''; $$('[data-f="stock"][value=""]').forEach(rb => rb.checked = true); }
      if (k === 'sale') { S.sale = false; $$('[data-f="sale"]').forEach(cb => cb.checked = false); }
      if (k === 'tag') { S.tags = S.tags.filter(x => x !== v); $$(`[data-tag="${CSS.escape(v)}"]`).forEach(b => b.classList.remove('on')); }
      S.paged = 1; fetchResults(); return;
    }
    if (e.target.closest('[data-clear-all]')) {
      e.preventDefault();
      S = { ...DEF, cats: [], tags: [], attrs: {}, ratings: [], perpage: S.perpage, view: S.view, orderby: DEF.orderby };
      $$('[data-shop-search]').forEach(i => i.value = '');
      syncPills();
      syncPriceDOM(null, null);
      // Uncheck all rail inputs then refetch (keep DOM + state aligned).
      $$('[data-f="cat"],[data-f="rating"],[data-f="attr"],[data-f="sale"]').forEach(cb => cb.checked = false);
      $$('[data-f="stock"][value=""]').forEach(cb => cb.checked = true);
      $$('[data-tag]').forEach(b => b.classList.remove('on'));
      fetchResults();
      toast('All filters cleared');
    }
  });

  /* mobile filter drawer (unified with global panel/scrim/Escape/focus controller) */
  const fdrawer = $('[data-fdrawer]');
  const scrim = $('#scrim');
  function openFilters() {
    if (window.digistoreOpenPanel && fdrawer) {
      window.digistoreOpenPanel(fdrawer);
      return;
    }
    fdrawer?.classList.add('on');
    scrim?.classList.add('on');
    document.body.classList.add('no-scroll');
  }
  function closeFilters() {
    if (window.digistoreCloseAll) {
      window.digistoreCloseAll();
      return;
    }
    fdrawer?.classList.remove('on');
    if (!$('#cart')?.classList.contains('on') && !$('#mnav')?.classList.contains('on')) {
      scrim?.classList.remove('on');
      document.body.classList.remove('no-scroll');
    }
  }
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-open-filters]')) { e.preventDefault(); openFilters(); }
    if (e.target.closest('[data-close-fdrawer]')) { e.preventDefault(); closeFilters(); }
  });

  /* ---------- AJAX fetch ---------- */
  let seq = 0;
  function skeletons(n) {
    grid.innerHTML = Array.from({ length: n }, () => `<div class="skel"><div class="skel__m"></div><div class="skel__b"><div class="skel__l" style="width:40%"></div><div class="skel__l" style="width:88%"></div><div class="skel__l" style="width:64%"></div></div></div>`).join('');
  }

  function fetchResults(scroll) {
    const my = ++seq;
    renderChips();
    pushURL();
    const fd = new FormData();
    fd.append('action', 'digistore_shop_query');
    fd.append('nonce', nonce);
    fd.append('state', JSON.stringify({
      q: S.q, cats: S.cats, tags: S.tags, attrs: S.attrs,
      min: S.min, max: S.max, ratings: S.ratings, stock: S.stock,
      sale: S.sale ? 1 : 0, orderby: S.orderby, paged: S.paged,
      perpage: S.perpage, view: S.view,
    }));
    skeletons(Math.min(S.perpage, 6));
    fetch(ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (my !== seq || !res?.success) return;
        grid.classList.toggle('list-view', S.view === 'list');
        grid.innerHTML = res.data.html;
        window.digistoreRevealImages?.(grid);
        if (pager) pager.innerHTML = res.data.pager || '';
        const count = $('.toolbar__count', results);
        if (count && res.data.countHtml) count.innerHTML = res.data.countHtml;
        $$('[data-total]').forEach(el => el.textContent = res.data.total);
        const nores = $('[data-nores]');
        if (nores) nores.style.display = res.data.total ? 'none' : 'block';
        else if (!res.data.total && !$('.nores', results)) {
          const d = document.createElement('div');
          d.className = 'nores'; d.setAttribute('data-nores', '');
          d.innerHTML = `<i class="fa-solid fa-magnifying-glass"></i><h3>No products match your filters</h3><p>Try widening your price range, removing a filter, or searching for a different keyword.</p><button type="button" class="btn btn--brand" data-clear-all><i class="fa-solid fa-rotate-left"></i> Reset all filters</button>`;
          grid.insertAdjacentElement('afterend', d);
        }
        if (scroll) $('.shop')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      })
      .catch(() => { /* keep skeletons -> fallback full reload */ location.reload(); });
  }

  /* newsletter (reuse subscribe endpoint) */
  document.addEventListener('submit', (e) => {
    const f = e.target.closest('[data-shop-nl]');
    if (!f) return;
    e.preventDefault();
    const email = f.querySelector('input[type="email"]')?.value || '';
    const fd = new FormData();
    fd.append('action', 'digistore_subscribe');
    fd.append('nonce', window.digistoreData?.nonce || '');
    fd.append('email', email);
    fetch(ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => toast(res?.success ? res.data.message : (res?.data?.message || 'Subscription failed'), res?.success ? 'fa-circle-check' : 'fa-circle-exclamation'))
      .catch(() => toast('Network error', 'fa-circle-exclamation'));
  });

  /* init */
  renderChips();
  syncPills();
  $$('[data-slider]').forEach(paintSlider);
  window.addEventListener('popstate', () => { S = loadFromURL(); syncPills(); fetchResults(); });
})();
