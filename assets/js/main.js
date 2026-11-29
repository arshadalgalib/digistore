/**
 * DigiStore — Core Global JavaScript
 * Modern, vanilla, zero-dependency, lightweight
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const dcur = (window.digistoreData && window.digistoreData.currency) || '$';
  const ddec = (window.digistoreData && typeof window.digistoreData.decimals === 'number') ? window.digistoreData.decimals : 2;
  const dmoney = n => dcur + ' ' + Number(n).toLocaleString(undefined, { minimumFractionDigits: ddec, maximumFractionDigits: ddec });

  /* ============================================================
     TOAST NOTIFICATIONS
     ============================================================ */
  let toastWrap = $('#toasts');
  if (!toastWrap) {
    toastWrap = document.createElement('div');
    toastWrap.id = 'toasts';
    toastWrap.className = 'toasts';
    toastWrap.setAttribute('role', 'status');
    toastWrap.setAttribute('aria-live', 'polite');
    document.body.appendChild(toastWrap);
  }

  window.digistoreToast = function (msg, icon = 'fa-circle-check', type = '') {
    const icoStr = String(icon || 'fa-circle-check');
    let kind = type;
    if (!kind) {
      if (/exclamation|xmark|triangle|ban/i.test(icoStr)) kind = 'err';
      else if (/circle-info|\binfo\b/i.test(icoStr)) kind = 'info';
      else kind = 'ok';
    }
    // Keep at most 3 toasts on screen so rapid actions stay calm and readable.
    while (toastWrap.children.length >= 3) {
      toastWrap.firstElementChild.remove();
    }
    const el = document.createElement('div');
    el.className = 'toast toast--' + kind;
    el.setAttribute('role', kind === 'err' ? 'alert' : 'status');
    el.setAttribute('title', 'Click to dismiss');
    const icoClass = icoStr.startsWith('fa-') ? `fa-solid ${icoStr}` : icoStr;
    const ico = document.createElement('i');
    ico.className = icoClass;
    ico.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span');
    text.textContent = String(msg);
    el.appendChild(ico);
    el.appendChild(text);
    toastWrap.appendChild(el);
    requestAnimationFrame(() => el.classList.add('on'));

    let timer = null;
    const duration = kind === 'err' ? 4200 : 2800;
    const dismiss = () => {
      clearTimeout(timer);
      if (!el.isConnected) return;
      el.classList.remove('on');
      setTimeout(() => el.remove(), 260);
    };
    const arm = (ms) => {
      clearTimeout(timer);
      timer = setTimeout(dismiss, ms);
    };
    el.addEventListener('click', dismiss);
    el.addEventListener('mouseenter', () => clearTimeout(timer));
    el.addEventListener('mouseleave', () => arm(1600));
    arm(duration);
  };

  /* ============================================================
     ANNOUNCEMENT BAR DISMISSAL (smooth collapse)
     ============================================================ */
  const announce = $('#announce');
  const announceX = $('#announceX');
  if (announce && announceX) {
    if (localStorage.getItem('digistore_announce_closed') === 'true') {
      announce.style.display = 'none';
    } else {
      announceX.addEventListener('click', () => {
        announce.classList.add('is-hiding');
        localStorage.setItem('digistore_announce_closed', 'true');
        setTimeout(() => { announce.style.display = 'none'; }, 320);
      });
    }
  }

  /* ============================================================
     HEADER & BACK-TO-TOP SCROLL STATE (single rAF-throttled loop)
     ============================================================ */
  const hdr = $('#hdr');
  const toTop = $('#toTop');
  const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (hdr || toTop) {
    let scrollTick = false;
    let isStuck = false;
    const syncScroll = () => {
      scrollTick = false;
      const y = window.scrollY;
      if (hdr) {
        const nextStuck = isStuck ? y > 12 : y > 24;
        if (nextStuck !== isStuck) {
          isStuck = nextStuck;
          hdr.classList.toggle('scrolled', isStuck);
          hdr.classList.toggle('stuck', isStuck);
        }
      }
      if (toTop) {
        toTop.classList.toggle('on', y > 400);
      }
    };
    window.addEventListener('scroll', () => {
      if (!scrollTick) {
        scrollTick = true;
        requestAnimationFrame(syncScroll);
      }
    }, { passive: true });
    syncScroll();
  }

  /* ============================================================
     PANEL / DRAWER / MODAL CONTROLLER (exclusive + focus trap + no CLS)
     ============================================================ */
  const scrim = $('#scrim');
  const burger = $('#burger');
  const mnav = $('#mnav');
  const cart = $('#cart');
  const qv = $('#qv');
  const lbox = $('#lbox');
  const searchModal = $('#searchModal');
  const FOCUSABLE = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
  let activePanel = null;
  let lastTrigger = null;

  function allPanels() {
    const list = [mnav, cart, qv, lbox, searchModal];
    const fdrawer = document.querySelector('[data-fdrawer]');
    if (fdrawer) list.push(fdrawer);
    return list.filter(Boolean);
  }

  function lockBodyScroll() {
    if (document.body.classList.contains('no-scroll')) return;
    const hasStableGutter = window.CSS && CSS.supports && CSS.supports('scrollbar-gutter', 'stable');
    if (!hasStableGutter) {
      const sbw = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
      document.documentElement.style.setProperty('--ds-sbw', sbw + 'px');
    }
    document.body.classList.add('no-scroll');
  }

  function unlockBodyScroll() {
    document.body.classList.remove('no-scroll');
    document.documentElement.style.removeProperty('--ds-sbw');
  }

  function openPanel(el) {
    if (!el) return;
    if (!activePanel && document.activeElement && document.activeElement !== document.body) {
      lastTrigger = document.activeElement;
    }
    // Close any other open drawer/modal first so modals never stack over drawers.
    allPanels().forEach(p => {
      if (p !== el) {
        p.classList.remove('on');
        p.setAttribute('aria-hidden', 'true');
      }
    });
    if (burger && el !== mnav) {
      burger.classList.remove('on');
      burger.setAttribute('aria-expanded', 'false');
    }
    activePanel = el;
    el.classList.add('on');
    el.setAttribute('aria-hidden', 'false');
    if (scrim) scrim.classList.add('on');
    lockBodyScroll();
    requestAnimationFrame(() => {
      const target = el.querySelector(FOCUSABLE) || el;
      if (target === el && !el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
      try { target.focus({ preventScroll: true }); } catch (e) {}
    });
  }

  function closeAll() {
    allPanels().forEach(el => {
      el.classList.remove('on');
      el.setAttribute('aria-hidden', 'true');
    });
    activePanel = null;
    if (scrim) scrim.classList.remove('on');
    if (burger) {
      burger.classList.remove('on');
      burger.setAttribute('aria-expanded', 'false');
    }
    unlockBodyScroll();
    if (lastTrigger && document.contains(lastTrigger) && typeof lastTrigger.focus === 'function') {
      const t = lastTrigger;
      lastTrigger = null;
      try { t.focus({ preventScroll: true }); } catch (e) {}
    } else {
      lastTrigger = null;
    }
  }

  // Natural mobile swipe-to-close gesture on slide-over drawers.
  (function initDrawerSwipe() {
    let startX = 0, startY = 0, tracking = null;
    document.addEventListener('touchstart', (e) => {
      if (!activePanel || !e.touches || e.touches.length !== 1) return;
      if (activePanel === cart || activePanel === mnav || activePanel.matches('[data-fdrawer]')) {
        tracking = activePanel;
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
      }
    }, { passive: true });
    document.addEventListener('touchend', (e) => {
      if (!tracking || !e.changedTouches || !e.changedTouches.length) return;
      const dx = e.changedTouches[0].clientX - startX;
      const dy = Math.abs(e.changedTouches[0].clientY - startY);
      const isRightDrawer = tracking === cart;
      const panel = tracking;
      tracking = null;
      if (dy > 60) return;
      if ((isRightDrawer && dx > 72) || (!isRightDrawer && dx < -72)) {
        if (panel === activePanel) closeAll();
      }
    }, { passive: true });
  })();

  window.digistoreOpenPanel = openPanel;
  window.digistoreCloseAll = closeAll;

  window.digistoreRevealImages = function (root = document) {
    (root || document).querySelectorAll('.product__media img, .gal__stage img').forEach(img => {
      if (img.complete) img.classList.add('is-loaded');
      else {
        img.addEventListener('load', () => img.classList.add('is-loaded'), { once: true });
        img.addEventListener('error', () => img.classList.add('is-loaded'), { once: true });
      }
    });
  };
  window.digistoreRevealImages();

  if (burger) {
    burger.addEventListener('click', () => {
      const isOpen = mnav && mnav.classList.contains('on');
      if (isOpen) {
        closeAll();
      } else {
        burger.classList.add('on');
        burger.setAttribute('aria-expanded', 'true');
        openPanel(mnav);
      }
    });
  }

  const btnCart = $('#btnCart');
  if (btnCart) {
    btnCart.addEventListener('click', (e) => {
      e.preventDefault();
      if (window.digistoreData?.wcActive) window.digistoreRefreshWcCart();
      openPanel(cart);
    });
  }

  if (scrim) {
    scrim.addEventListener('click', closeAll);
  }

  document.addEventListener('click', (e) => {
    if (e.target.closest('.js-close')) {
      e.preventDefault();
      closeAll();
    }
  });

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAll();
      if (window.digistoreCloseDrops) window.digistoreCloseDrops();
      return;
    }
    if (e.key === 'Tab' && activePanel && activePanel.classList.contains('on')) {
      const items = [...activePanel.querySelectorAll(FOCUSABLE)].filter(el => el.offsetParent !== null);
      if (!items.length) {
        e.preventDefault();
        activePanel.focus();
        return;
      }
      const first = items[0];
      const last = items[items.length - 1];
      if (e.shiftKey && (document.activeElement === first || !activePanel.contains(document.activeElement))) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && (document.activeElement === last || !activePanel.contains(document.activeElement))) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  /* ============================================================
     GLOBAL SHOPPING CART (CLIENT-SIDE SYNC & STORAGE)
     ============================================================ */
  const CART_KEY = 'digistore_cart_items';
  let CART = [];

  try {
    const stored = localStorage.getItem(CART_KEY);
    if (stored) CART = JSON.parse(stored);
  } catch (err) {
    CART = [];
  }

  // Fresh lookups every time: WC fragments replace these nodes, so cached
  // references would point at detached elements after the first update.
  const cartEls = () => ({
    body: document.getElementById('cartBody'),
    count: document.getElementById('cartCount'),
    total: document.getElementById('cartTotal'),
    qtyTxt: document.getElementById('cartQtyTxt'),
  });

  window.digistoreGetCart = () => CART;

  window.digistoreSaveCart = () => {
    try {
      localStorage.setItem(CART_KEY, JSON.stringify(CART));
    } catch (e) {}
    window.digistoreDrawCart();
  };

  window.digistoreAddToCart = (item) => {
    const existing = CART.find(x => x.id === item.id);
    if (existing) {
      existing.qty = (existing.qty || 1) + 1;
    } else {
      CART.push({
        id: item.id,
        title: item.title,
        price: Number(item.price),
        img: item.img || '',
        cat: item.cat || 'Digital Product',
        qty: 1
      });
    }
    window.digistoreSaveCart();
    window.digistoreToast(`Added ${item.title} to cart`, 'fa-cart-plus');
    if (cart) openPanel(cart);
  };

  window.digistoreDrawCart = function () {
    const { body: cartBody, count: cartCount, total: cartTotal, qtyTxt: cartQtyTxt } = cartEls();
    if (!cartCount && !cartBody) return;
    // WooCommerce mode: drawer is server-rendered; never overwrite with local data.
    if (window.digistoreData?.wcActive && cartBody?.dataset.wc === '1') return;
    const qty = CART.reduce((s, l) => s + (l.qty || 1), 0);
    const total = CART.reduce((s, l) => s + ((l.qty || 1) * Number(l.price)), 0);

    if (cartCount) cartCount.textContent = qty;
    if (cartQtyTxt) cartQtyTxt.textContent = `(${qty} item${qty === 1 ? '' : 's'})`;
    if (cartTotal) cartTotal.textContent = dmoney(total);

    if (cartBody) {
      const make = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = String(text);
        return node;
      };
      cartBody.replaceChildren();
      if (CART.length === 0) {
        const empty = make('div', 'empty');
        const icon = make('i', 'fa-solid fa-bag-shopping');
        const message = make('p', '', cartBody.dataset.empty || 'Your cart is empty. Explore the marketplace to get started.');
        empty.appendChild(icon);
        empty.appendChild(message);
        cartBody.appendChild(empty);
      } else {
        CART.forEach(l => {
          const row = make('div', 'citem');
          row.dataset.id = String(l.id);
          const image = document.createElement('img');
          image.src = l.img || '';
          image.alt = String(l.title || '');
          const details = make('div');
          details.appendChild(make('span', 'cat', l.cat || 'Digital'));
          details.appendChild(make('h5', '', l.title || ''));
          const quantity = make('div', 'qty');
          const decrease = make('button', '', '');
          decrease.type = 'button'; decrease.dataset.dec = String(l.id); decrease.setAttribute('aria-label', 'Decrease quantity');
          const minus = make('i', 'fa-solid fa-minus'); decrease.appendChild(minus);
          quantity.appendChild(decrease);
          quantity.appendChild(make('b', '', l.qty || 1));
          const increase = make('button', '', '');
          increase.type = 'button'; increase.dataset.inc = String(l.id); increase.setAttribute('aria-label', 'Increase quantity');
          const plus = make('i', 'fa-solid fa-plus'); increase.appendChild(plus);
          quantity.appendChild(increase);
          details.appendChild(quantity);
          const right = make('div', 'citem__r');
          right.appendChild(make('strong', '', dmoney(l.price * (l.qty || 1))));
          const remove = make('button', '', 'Remove');
          remove.type = 'button'; remove.dataset.del = String(l.id); remove.setAttribute('aria-label', 'Remove item');
          right.appendChild(remove);
          row.appendChild(image); row.appendChild(details); row.appendChild(right);
          cartBody.appendChild(row);
        });
      }
    }
  };

  // Delegated on document: #cartBody itself gets replaced by WC fragments,
  // so a listener bound to it would die after the first update.
  document.addEventListener('click', (e) => {
    const scope = e.target.closest && e.target.closest('#cartBody');
    if (!scope) return;
    {
      // WooCommerce mini-cart controls (server-side).
      const winc = e.target.closest('[data-wc-inc]');
      const wdec = e.target.closest('[data-wc-dec]');
      const wdel = e.target.closest('[data-wc-del]');
      if (winc || wdec || wdel) {
        e.preventDefault();
        const el = winc || wdec || wdel;
        const row = el.closest('.citem');
        if (row) row.classList.add('is-busy');
        const key = el.dataset.wcInc || el.dataset.wcDec || el.dataset.wcDel || '';
        const op = winc ? 'inc' : (wdec ? 'dec' : 'del');
        window.digistoreRefreshWcCart(op, key).finally(() => {
          if (row && row.isConnected) row.classList.remove('is-busy');
        });
        if (op === 'del') window.digistoreToast('Item removed from cart', 'fa-trash', 'info');
        return;
      }
      const inc = e.target.closest('[data-inc]');
      const dec = e.target.closest('[data-dec]');
      const del = e.target.closest('[data-del]');

      if (inc) {
        const item = CART.find(x => String(x.id) === inc.dataset.inc);
        if (item) item.qty = (item.qty || 1) + 1;
        window.digistoreSaveCart();
      }
      if (dec) {
        const item = CART.find(x => String(x.id) === dec.dataset.dec);
        if (item) {
          item.qty = (item.qty || 1) - 1;
          if (item.qty < 1) CART = CART.filter(x => String(x.id) !== dec.dataset.dec);
          window.digistoreSaveCart();
        }
      }
      if (del) {
        CART = CART.filter(x => String(x.id) !== del.dataset.del);
        window.digistoreSaveCart();
        window.digistoreToast('Item removed from cart', 'fa-trash');
      }
    }
  });

  document.addEventListener('click', (e) => {
    const btnCheckout = e.target.closest && e.target.closest('#checkout');
    if (!btnCheckout) return;
    {
      e.preventDefault();
      if (window.digistoreData?.wcActive) {
        const n = parseInt((document.getElementById('cartCount') || {}).textContent, 10);
        if (!n) {
          window.digistoreToast('Your cart is empty', 'fa-circle-info');
          return;
        }
        window.location.href = btnCheckout.getAttribute('href') || window.digistoreData?.checkoutUrl || '/checkout/';
        return;
      }
      if (!CART.length) {
        window.digistoreToast('Your cart is empty', 'fa-circle-info');
        return;
      }
      // Redirect to checkout page
      const checkoutUrl = window.digistoreData?.checkoutUrl || '/checkout/';
      window.location.href = checkoutUrl;
    }
  });

  /* ============================================================
     WOOCOMMERCE CART SYNC (server-side cart when WC is active)
     ============================================================ */
  window.digistoreRefreshWcCart = function (op, key) {
    if (!window.digistoreData?.wcActive || !window.digistoreData?.ajaxUrl) return Promise.resolve();
    const body = new FormData();
    body.append('action', 'digistore_wc_minicart');
    body.append('nonce', window.digistoreData.nonce);
    body.append('op', op || 'get');
    body.append('key', key || '');
    return fetch(window.digistoreData.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (!res || !res.success || !res.data) return;
        const els = cartEls();
        if (els.body && res.data.html) els.body.innerHTML = res.data.html;
        if (els.count) els.count.textContent = res.data.count;
        if (els.qtyTxt) els.qtyTxt.textContent = `(${res.data.count} item${res.data.count === 1 ? '' : 's'})`;
        if (els.total && res.data.total) els.total.innerHTML = res.data.total;
      })
      .catch(() => {});
  };

  window.digistoreWcAdd = function (productId, qty) {
    // Optimistic badge bump — reconciled with the server response below.
    const badge = document.getElementById('cartCount');
    if (badge) {
      const cur = parseInt(badge.textContent, 10);
      if (!isNaN(cur)) badge.textContent = cur + (qty || 1);
    }
    const url = (window.digistoreData?.homeUrl || '/') + '?wc-ajax=add_to_cart';
    const body = new FormData();
    body.append('product_id', productId);
    body.append('quantity', qty || 1);
    return fetch(url, { method: 'POST', body, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        // Apply WooCommerce fragments (badge, totals, drawer).
        let hasBody = false;
        if (res && res.fragments) {
          Object.keys(res.fragments).forEach(sel => {
            if (sel === '#cartBody') hasBody = true;
            const nodes = document.querySelectorAll(sel);
            nodes.forEach(n => {
              const tmp = document.createElement('div');
              tmp.innerHTML = res.fragments[sel];
              const fresh = tmp.firstElementChild;
              if (fresh) n.replaceWith(fresh);
            });
          });
        }
        if (res && res.error) throw new Error('add-failed');
        if (window.jQuery) {
          window.jQuery(document.body).trigger('added_to_cart', [res?.fragments || {}, res?.cart_hash || '']);
        }
        // Fragments already include the drawer — skip the extra roundtrip.
        if (!hasBody) return window.digistoreRefreshWcCart();
      });
  };

  // Initial draw
  window.digistoreDrawCart();

  /* ============================================================
     GLOBAL ADD-TO-CART DELEGATION
     ============================================================ */
  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-add]');
    if (addBtn) {
      e.preventDefault();
      if (addBtn.disabled || addBtn.classList.contains('is-loading')) return;
      const card = addBtn.closest('.card.product, .product, .phero');
      const id = addBtn.dataset.add || card?.dataset.id || '1';
      const setState = (state, label) => {
        if (state === 'idle') {
          addBtn.disabled = false;
          addBtn.classList.remove('is-loading', 'is-added', 'is-error');
          if (addBtn.dataset.orig) addBtn.innerHTML = addBtn.dataset.orig;
          return;
        }
        if (!addBtn.dataset.orig) addBtn.dataset.orig = addBtn.innerHTML;
        addBtn.classList.remove('is-loading', 'is-added', 'is-error');
        addBtn.classList.add(state);
        if (state === 'is-loading') {
          addBtn.disabled = true;
          addBtn.innerHTML = '<i class="fa-solid fa-circle-notch"></i><span>Adding…</span>';
        } else if (state === 'is-added') {
          addBtn.disabled = true;
          addBtn.innerHTML = '<i class="fa-solid fa-check"></i><span>' + (label || 'Added') + '</span>';
        }
      };
      const fail = () => {
        setState('is-error');
        window.digistoreRefreshWcCart && window.digistoreRefreshWcCart();
        window.digistoreToast('Could not add to cart', 'fa-circle-info');
        setTimeout(() => setState('idle'), 900);
      };
      // WooCommerce mode: real server-side add (simple products).
      if (window.digistoreData?.wcActive && /^\d+$/.test(String(id).trim())) {
        setState('is-loading');
        window.digistoreWcAdd(String(id).trim(), 1)
          .then(() => {
            setState('is-added');
            const title = addBtn.dataset.title || card?.querySelector('.product__title')?.textContent?.trim() || 'Product';
            window.digistoreToast(`Added ${title} to cart`, 'fa-cart-plus');
            if (cart) openPanel(cart);
            setTimeout(() => setState('idle'), 1800);
          })
          .catch(fail);
        return;
      }
      const title = addBtn.dataset.title || card?.querySelector('.product__title, h1, h3')?.textContent?.trim() || 'Digital Product';
      const price = addBtn.dataset.price || card?.querySelector('.price__now, .v, .phero__price strong')?.textContent?.replace(/[^0-9.]/g, '') || 49;
      const img = addBtn.dataset.img || card?.querySelector('img')?.src || '';
      const cat = addBtn.dataset.cat || card?.querySelector('.product__cat')?.textContent?.trim() || 'Theme';

      setState('is-loading');
      setTimeout(() => {
        try {
          window.digistoreAddToCart({ id, title, price, img, cat });
          setState('is-added');
          setTimeout(() => setState('idle'), 1800);
        } catch (err) { fail(); }
      }, 350);
    }
  });

  /* ============================================================
     QUICK VIEW MODAL (server-rendered WooCommerce AJAX with card fallback)
     ============================================================ */
  const qvContent = $('#qvContent');
  document.addEventListener('click', (e) => {
    const qvBtn = e.target.closest('[data-qv]');
    if (!qvBtn || !qvContent) return;
    e.preventDefault();
    const card = qvBtn.closest('.card.product');
    const id = String(qvBtn.dataset.qv || '').trim();

    // Real product IDs load authoritative server-rendered WooCommerce markup
    // (accurate stock, variations, external URLs, short description & pricing).
    if (/^\d+$/.test(id) && window.digistoreData?.ajaxUrl && window.digistoreData?.nonce) {
      qvContent.innerHTML =
        '<div class="qv-skel" aria-busy="true" aria-label="Loading product preview">' +
          '<div class="qv-skel__m"></div>' +
          '<div class="qv-skel__b">' +
            '<div class="qv-skel__l" style="width:36%"></div>' +
            '<div class="qv-skel__l" style="width:82%;height:24px"></div>' +
            '<div class="qv-skel__l" style="width:94%"></div>' +
            '<div class="qv-skel__l" style="width:74%"></div>' +
            '<div class="qv-skel__l" style="width:45%;height:28px;margin-top:12px"></div>' +
            '<div class="qv-skel__l" style="width:100%;height:46px;border-radius:999px;margin-top:8px"></div>' +
          '</div>' +
        '</div>';
      openPanel(qv);
      const fd = new FormData();
      fd.append('action', 'digistore_quick_view');
      fd.append('nonce', window.digistoreData.nonce);
      fd.append('product_id', id);
      fetch(window.digistoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(r => r.json())
        .then(res => {
          if (res && res.success && res.data && res.data.html) {
            qvContent.innerHTML = res.data.html;
          } else {
            closeAll();
            window.digistoreToast?.(res?.data?.message || 'Product unavailable', 'fa-circle-exclamation');
          }
        })
        .catch(() => {
          closeAll();
          window.digistoreToast?.('Could not load product preview', 'fa-circle-exclamation');
        });
      return;
    }

    // Demo-only card fallback (non-numeric IDs when catalog is empty).
    const title = card?.querySelector('.product__title')?.textContent || 'Product Preview';
    const cat = card?.querySelector('.product__cat')?.textContent || 'Digital Asset';
    const desc = card?.querySelector('.product__desc')?.textContent || 'Premium digital download with lifetime updates.';
    const price = card?.querySelector('.price__now')?.textContent || '';
    const oldPrice = card?.querySelector('.price__old')?.textContent || '';
    const img = card?.querySelector('.product__media img')?.src || '';

    const make = (tag, className, text) => {
      const node = document.createElement(tag);
      if (className) node.className = className;
      if (text !== undefined) node.textContent = String(text);
      return node;
    };
    const imageBox = make('div', 'qv__img');
    const image = document.createElement('img');
    image.src = img;
    image.alt = String(title);
    const close = make('button', 'icon-btn qv__x js-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close');
    close.appendChild(make('i', 'fa-solid fa-xmark'));
    imageBox.appendChild(image);
    imageBox.appendChild(close);
    const bodyBox = make('div', 'qv__body');
    bodyBox.appendChild(make('p', 'product__cat', cat));
    bodyBox.appendChild(make('h3', '', title));
    const meta = make('div', 'product__meta');
    const starsNode = card?.querySelector('.stars');
    if (starsNode) meta.appendChild(starsNode.cloneNode(true));
    bodyBox.appendChild(meta);
    bodyBox.appendChild(make('p', '', desc));
    const foot = make('div', 'product__foot');
    foot.style.border = '0';
    foot.style.paddingTop = '6px';
    const priceBox = make('div');
    priceBox.appendChild(make('span', 'price__now', price));
    if (oldPrice) priceBox.appendChild(make('span', 'price__old', oldPrice));
    const addButton = make('button', 'btn btn--brand');
    addButton.type = 'button';
    addButton.dataset.add = String(id);
    addButton.dataset.title = String(title);
    addButton.dataset.price = String(price).replace(/[^0-9.]/g, '');
    addButton.dataset.img = String(img);
    addButton.dataset.cat = String(cat);
    addButton.appendChild(make('i', 'fa-solid fa-cart-plus'));
    addButton.appendChild(document.createTextNode(' Add to cart'));
    foot.appendChild(priceBox); foot.appendChild(addButton);
    bodyBox.appendChild(foot);
    qvContent.replaceChildren(imageBox, bodyBox);
    openPanel(qv);
  });

  /* ============================================================
     LIGHTBOX
     ============================================================ */
  const lboxImg = $('#lboxImg');
  document.addEventListener('click', (e) => {
    const lboxTrigger = e.target.closest('[data-lbox]');
    if (lboxTrigger && lbox && lboxImg) {
      e.preventDefault();
      const src = lboxTrigger.dataset.lbox || lboxTrigger.href || lboxTrigger.querySelector('img')?.src;
      if (src) {
        lboxImg.src = src;
        openPanel(lbox);
      }
    }
  });

  /* ============================================================
     SEARCH OVERLAY / MODAL
     ============================================================ */
  const btnSearch = $('#btnSearch');
  if (btnSearch && searchModal) {
    btnSearch.addEventListener('click', (e) => {
      e.preventDefault();
      openPanel(searchModal);
      const input = searchModal.querySelector('input[type="search"]');
      if (input) setTimeout(() => input.focus(), 100);
    });
  }

  /* ============================================================
     BACK TO TOP BUTTON
     ============================================================ */
  if (toTop) {
    toTop.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    });
  }

  /* ============================================================
     SMOOTH SCROLL ANCHORS (supports #id and absolute same-page URLs)
     ============================================================ */
  $$('a[href*="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      let href = a.getAttribute('href');
      if (!href || href === '#' || !href.includes('#')) return;
      const hash = href.slice(href.indexOf('#'));
      if (hash.length < 2) return;
      // Only smooth-scroll when the link points at the current page.
      try {
        const linkUrl = new URL(href, window.location.href);
        const pageUrl = new URL(window.location.href);
        if (linkUrl.pathname !== pageUrl.pathname || linkUrl.hostname !== pageUrl.hostname) return;
      } catch (err) {
        return;
      }
      const target = $(hash);
      if (target) {
        e.preventDefault();
        closeAll();
        const offset = 88;
        const top = target.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        history.replaceState(null, '', hash);
      }
    });
  });

  // Footer year update
  const yr = $('#yr');
  if (yr) yr.textContent = new Date().getFullYear();

  /* ============================================================
     SCROLL REVEAL (.rv) — GLOBAL.
     Previously only home.js/product.js set up observers, so
     `.sec-head.rv` on Cart/Checkout/Account stayed opacity:0
     forever (invisible headings). classList.add('in') is
     idempotent — page scripts' own observers remain harmless.
     ============================================================ */
  const rvEls = $$('.rv:not(.in)');
  if (rvEls.length) {
    if ('IntersectionObserver' in window) {
      const rvIo = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('in');
            rvIo.unobserve(entry.target);
          }
        });
      }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
      rvEls.forEach((el) => rvIo.observe(el));
    } else {
      rvEls.forEach((el) => el.classList.add('in'));
    }
  }

  /* ============================================================
     NAV SYSTEM — dropdowns / drawer accordion / footer
     accordion / scrollspy. Progressive enhancement: markup +
     CSS hover already work; this adds touch, keyboard and
     dynamic behavior.
     ============================================================ */
  (function initMenus() {
    const nav = $('.nav__list');
    const finePointer = window.matchMedia('(hover:hover) and (pointer:fine)').matches;

    function closeNavDrops(except) {
      $$('.nav__item.open').forEach((el) => {
        if (el === except) return;
        el.classList.remove('open');
        const l = el.querySelector(':scope > .nav__link');
        if (l) l.setAttribute('aria-expanded', 'false');
      });
    }
    window.digistoreCloseDrops = closeNavDrops;

    // Keep dropdowns inside the viewport (flip to the other side).
    function fitDrop(item) {
      const panel = item.querySelector(':scope > .sub-menu, :scope > .mega');
      if (!panel) return;
      item.classList.remove('nav__item--edge');
      const r = panel.getBoundingClientRect();
      if (r.right > window.innerWidth - 8) item.classList.add('nav__item--edge');
    }

    if (nav) {
      // Touch: first tap opens, second tap follows the link.
      // .js-drop (fallback mega parents): always toggle-first.
      nav.addEventListener('click', (e) => {
        const link = e.target.closest('.nav__link');
        if (!link) return;
        const item = link.closest('.nav__item');
        if (!item || !item.classList.contains('nav__item--parent')) return;
        const mustToggle = !finePointer || link.classList.contains('js-drop');
        if (mustToggle && !item.classList.contains('open')) {
          e.preventDefault();
          closeNavDrops(item);
          item.classList.add('open');
          link.setAttribute('aria-expanded', 'true');
          fitDrop(item);
        }
      });

      nav.addEventListener('keydown', (e) => {
        const link = e.target.closest('.nav__link');
        if (!link) return;
        const item = link.closest('.nav__item');
        if (e.key === 'Escape') {
          closeNavDrops();
          return;
        }
        if (item && item.classList.contains('nav__item--parent') && e.key === 'ArrowDown') {
          e.preventDefault();
          closeNavDrops(item);
          item.classList.add('open');
          link.setAttribute('aria-expanded', 'true');
          fitDrop(item);
          const first = item.querySelector('.sub-menu a, .mega a');
          // Panel fades in (~var(--t)); focus once it is visible so
          // keyboard users land on the first submenu link.
          if (first) setTimeout(() => first.focus(), 90);
        }
      });

      nav.addEventListener('mouseover', (e) => {
        const item = e.target.closest('.nav__item--parent');
        if (item && finePointer) fitDrop(item);
      });

      document.addEventListener('click', (e) => {
        if (!e.target.closest('.nav')) closeNavDrops();
      });
      document.addEventListener('focusin', (e) => {
        if (!e.target.closest('.nav')) closeNavDrops();
      });
    }

    // Mobile drawer accordion (works at any nesting depth).
    const mnav = $('#mnav');
    if (mnav) {
      mnav.addEventListener('click', (e) => {
        const tog = e.target.closest('.mnav__toggle');
        if (!tog) return;
        const row = tog.closest('.mnav__row');
        if (!row) return;
        const sub = row.querySelector(':scope > .mnav__sub');
        [...row.parentElement.children]
          .filter((c) => c !== row && c.classList && c.classList.contains('open'))
          .forEach((sib) => {
            sib.classList.remove('open');
            const st = sib.querySelector(':scope > .mnav__toggle');
            if (st) st.setAttribute('aria-expanded', 'false');
            const ss = sib.querySelector(':scope > .mnav__sub');
            if (ss) ss.style.maxHeight = '0px';
          });
        if (row.classList.contains('open')) {
          row.classList.remove('open');
          tog.setAttribute('aria-expanded', 'false');
          if (sub) sub.style.maxHeight = '0px';
        } else {
          row.classList.add('open');
          tog.setAttribute('aria-expanded', 'true');
          if (sub) sub.style.maxHeight = sub.scrollHeight + 'px';
        }
      });
    }

    // Footer accordion (mobile only; desktop columns stay open).
    const mqFoot = window.matchMedia('(max-width:768px)');
    function syncFoot() {
      $$('.fcol').forEach((col) => {
        const btn = col.querySelector('.fcol__hd');
        if (!btn) return;
        if (mqFoot.matches) {
          col.classList.remove('open');
          btn.setAttribute('aria-expanded', 'false');
        } else {
          col.classList.add('open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    }
    document.addEventListener('click', (e) => {
      const hd = e.target.closest('.fcol__hd');
      if (!hd || !mqFoot.matches) return;
      const col = hd.closest('.fcol');
      if (!col) return;
      const open = col.classList.toggle('open');
      hd.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    if (typeof mqFoot.addEventListener === 'function') {
      mqFoot.addEventListener('change', syncFoot);
    }
    syncFoot();

    // Scrollspy: highlight nav links whose section is in view.
    const spyLinks = $$('.nav a[href*="#"], #mnav a[href*="#"]').filter((a) => {
      const href = a.getAttribute('href');
      if (!href || href.indexOf('#') < 0) return false;
      try {
        const u = new URL(href, window.location.href);
        const p = new URL(window.location.href);
        return u.hostname === p.hostname && u.pathname === p.pathname && u.hash.length > 1;
      } catch (err) {
        return false;
      }
    });
    if (spyLinks.length && 'IntersectionObserver' in window) {
      // Same-page anchors are all flagged current-menu-item by WP core —
      // hand highlight duty to the scrollspy so exactly one item is live.
      spyLinks.forEach((a) => {
        const own = a.closest('li');
        if (own) own.classList.remove('current-menu-item', 'current_page_item', 'current-menu-ancestor');
        const top = a.closest('.nav__item, .mnav__row');
        if (top && top !== own) top.classList.remove('current-menu-item', 'current_page_item', 'current-menu-ancestor');
        a.removeAttribute('aria-current');
      });
      const map = {};
      spyLinks.forEach((a) => {
        const href = a.getAttribute('href');
        const id = href.slice(href.indexOf('#') + 1);
        (map[id] = map[id] || []).push(a);
      });
      const ids = Object.keys(map).filter((id) => document.getElementById(id));
      if (ids.length) {
        const spy = new IntersectionObserver(
          (es) => {
            es.forEach((en) => {
              if (!en.isIntersecting) return;
              $$('.nav a.is-live, #mnav a.is-live').forEach((x) => x.classList.remove('is-live'));
              (map[en.target.id] || []).forEach((a) => a.classList.add('is-live'));
            });
          },
          { rootMargin: '-40% 0px -55% 0px' }
        );
        ids.forEach((id) => spy.observe(document.getElementById(id)));
      }
    }
  })();

})();
