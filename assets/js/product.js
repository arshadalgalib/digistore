/**
 * DigiStore — Single Product Interactivity
 * Gallery (counter/arrows/zoom/lightbox/keyboard/swipe), deal countdown,
 * Add-on price preview, qty stepper, variation glue (WooCommerce),
 * scrollspy, mobile buy bar, accordions, helpful votes, rating bars, share.
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const money = n => {
    const ph = $('.phero');
    const sym = (ph?.dataset.currency) || ((window.digistoreData && window.digistoreData.currency) || '$');
    const decRaw = ph?.dataset.decimals ?? window.digistoreData?.decimals;
    const dec = decRaw !== undefined && !isNaN(Number(decRaw)) ? Number(decRaw) : 2;
    return sym + ' ' + Number(n).toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec });
  };

  /* ============================================================
     GALLERY
     ============================================================ */
  const galMain = $('#galMain');
  const galThumbs = $('#galThumbs');
  const galIdx = $('#galIdx');
  const thumbs = $$('#galThumbs .thumb');
  const lbox = $('#lbox');
  const lboxImg = $('#lboxImg');

  function shotList() {
    return thumbs.map(t => ({
      src: t.dataset.img || t.querySelector('img')?.src || '',
      alt: t.getAttribute('aria-label') || ''
    })).filter(s => s.src);
  }

  function currentIndex() {
    const act = thumbs.findIndex(t => t.classList.contains('active'));
    return act >= 0 ? act : 0;
  }

  function setShot(i, list) {
    list = list || shotList();
    if (!list.length || !galMain) return;
    const n = (i + list.length) % list.length;
    galMain.classList.remove('is-loaded');
    galMain.src = list[n].src;
    if (list[n].alt) galMain.alt = list[n].alt;
    if (galIdx) galIdx.textContent = n + 1;
    thumbs.forEach((t, k) => {
      t.classList.toggle('active', k === n);
      t.setAttribute('aria-current', k === n ? 'true' : 'false');
    });
    if (lboxImg && lbox && lbox.classList.contains('on')) lboxImg.src = list[n].src;
  }

  if (galMain) {
    const zoom = $('#galZoom');
    const openZoom = () => {
      if (!lboxImg || !lbox) return;
      lboxImg.src = galMain.currentSrc || galMain.src;
      if (window.digistoreOpenPanel) window.digistoreOpenPanel(lbox);
      else { lbox.classList.add('on'); document.body.classList.add('no-scroll'); }
    };
    zoom?.addEventListener('click', openZoom);
    galMain.addEventListener('click', () => { if (zoom) openZoom(); });
    galMain.style.cursor = 'zoom-in';
  }

  if (galMain && thumbs.length) {
    thumbs.forEach((thumb, i) => {
      thumb.addEventListener('click', () => setShot(i));
    });
    $('#galNext')?.addEventListener('click', () => setShot(currentIndex() + 1));
    $('#galPrev')?.addEventListener('click', () => setShot(currentIndex() - 1));
    // Swipe.
    let sx = null;
    const stage = $('.gal__stage');
    stage?.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
    stage?.addEventListener('touchend', e => {
      if (sx === null) return;
      const dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 48) setShot(currentIndex() + (dx < 0 ? 1 : -1));
      sx = null;
    }, { passive: true });
    // Keyboard in lightbox.
    document.addEventListener('keydown', e => {
      if (!lbox || !lbox.classList.contains('on')) return;
      if (e.key === 'ArrowRight') setShot(currentIndex() + 1);
      if (e.key === 'ArrowLeft') setShot(currentIndex() - 1);
    });
  }

  /* ============================================================
     DEAL COUNTDOWN
     ============================================================ */
  const deal = $('.deal[data-deal-ends]');
  if (deal) {
    const end = parseInt(deal.dataset.dealEnds, 10) * 1000;
    const h = $('#cdH'), m = $('#cdM'), s = $('#cdS');
    const pad = n => String(n).padStart(2, '0');
    const tick = () => {
      let secs = Math.max(0, Math.floor((end - Date.now()) / 1000));
      if (h) h.textContent = pad(Math.floor(secs / 3600));
      if (m) m.textContent = pad(Math.floor(secs % 3600 / 60));
      if (s) s.textContent = pad(secs % 60);
      if (secs <= 0 && deal) deal.style.display = 'none';
    };
    if (end > 0) { tick(); setInterval(tick, 1000); }
    else if (deal && !h) { /* static deal text, no timer */ }
  }

  /* ============================================================
     ADD-ON PRICE PREVIEW + QTY STEPPER (simple + variable aware)
     ============================================================ */
  const phero = $('.phero');
  const basePrice = phero ? Number(phero.dataset.regularPrice || 0) : 0;
  let unitPrice = basePrice;
  const priceDisplay = $('#productPrice');
  const grandEl = $('#grandTotal');
  const mbarPrice = $('#mbarPrice');
  const supAdd = $('#supAdd');
  const qVal = $('#qVal');
  const wcQty = document.querySelector('form.buybox-form input.qty, form.buybox-form input[name="quantity"]');
  let qty = 1;

  const readQty = () => {
    if (wcQty) {
      const v = parseInt(wcQty.value, 10);
      if (!isNaN(v) && v > 0) return Math.min(v, 99);
    }
    return qty;
  };

  const addonPrice = () => {
    if (!supAdd || !supAdd.checked) return 0;
    if (supAdd.dataset.addonPrice !== undefined && !isNaN(parseFloat(supAdd.dataset.addonPrice))) {
      return parseFloat(supAdd.dataset.addonPrice);
    }
    const t = supAdd.closest('.addon')?.querySelector('h5 span')?.textContent || '';
    const n = parseFloat(t.replace(/[^0-9.]/g, ''));
    return isNaN(n) ? 0 : n;
  };

  function previewPrice() {
    if (phero?.dataset.grouped || phero?.dataset.variable) return; // variable/grouped prices come from WC native markup.
    const q = readQty();
    const total = (unitPrice + addonPrice()) * q;
    if (priceDisplay) priceDisplay.textContent = money(unitPrice + addonPrice());
    if (grandEl) grandEl.textContent = money(total);
    if (mbarPrice) mbarPrice.textContent = money(total);
  }

  supAdd?.addEventListener('change', previewPrice);
  $('#qPlus')?.addEventListener('click', () => { qty = Math.min(qty + 1, 10); if (qVal) qVal.textContent = qty; previewPrice(); });
  $('#qMinus')?.addEventListener('click', () => { qty = Math.max(qty - 1, 1); if (qVal) qVal.textContent = qty; previewPrice(); });
  wcQty?.addEventListener('change', previewPrice);
  wcQty?.addEventListener('input', previewPrice);
  previewPrice();

  /* ============================================================
     VARIATION GLUE (WooCommerce core script does the work)
     ============================================================ */
  const varForm = $('form.variations_form, form[data-product_variations]');
  if (varForm) {
    // WooCommerce core (wc-add-to-cart-variation) fires jQuery events on this form.
    if (window.jQuery) {
      window.jQuery(varForm).on('show_variation', (e, variation) => {
        if (variation && typeof variation.display_price !== 'undefined') {
          unitPrice = Number(variation.display_price) || basePrice;
        }
        if (priceDisplay && variation.price_html) {
          let tmp = document.createElement('div');
          tmp.innerHTML = variation.price_html;
          const txt = tmp.textContent.trim().split('–')[0].trim();
          if (txt) priceDisplay.textContent = txt;
        }
        previewPrice();
        if (variation && variation.image && variation.image.src && galMain) {
          galMain.classList.remove('is-loaded');
          galMain.src = variation.image.src;
          if (galIdx) galIdx.textContent = '1';
        }
        const avail = $('.woocommerce-variation-availability');
        if (avail && variation && variation.availability_html) avail.innerHTML = variation.availability_html;
        if (mbarPrice && variation && typeof variation.display_price !== 'undefined') {
          mbarPrice.textContent = money(Number(variation.display_price) || basePrice);
        }
      });
      window.jQuery(varForm).on('hide_variation', () => { unitPrice = basePrice; previewPrice(); });
    }
  }

  /* ----- Buy box: AJAX add-to-cart (no reload), native submit for Buy Now ----- */
  const buyForm = $('form.buybox-form');
  $('#btnProductAdd')?.addEventListener('click', () => {
    buyForm?.querySelector('input[name="digistore_buy_now"]')?.remove();
  });
  $('#btnBuyNow')?.addEventListener('click', () => {
    if (!buyForm) return;
    if (buyForm.dataset.store === 'wc' && !buyForm.querySelector('input[name="digistore_buy_now"]')) {
      const flag = document.createElement('input');
      flag.type = 'hidden';
      flag.name = 'digistore_buy_now';
      flag.value = '1';
      buyForm.appendChild(flag);
    }
  });
  const applyWcFragments = (res) => {
    let hasBody = false;
    if (res && res.fragments) {
      Object.keys(res.fragments).forEach(sel => {
        if (sel === '#cartBody') hasBody = true;
        document.querySelectorAll(sel).forEach(n => {
          const tmp = document.createElement('div');
          tmp.innerHTML = res.fragments[sel];
          const fresh = tmp.firstElementChild;
          if (fresh) n.replaceWith(fresh);
        });
      });
    }
    return hasBody;
  };
  buyForm?.addEventListener('submit', (e) => {
    const isAdd = e.submitter && e.submitter.id === 'btnProductAdd';
    if (!isAdd || !buyForm || buyForm.dataset.store !== 'wc') return; // Buy Now / local mode: native submit.
    if (phero?.dataset.grouped) return; // Grouped products: native submit handles quantity[].
    // WC_AJAX::add_to_cart (WC 10.6+) expects product_id to BE the variation id
    // for variable products; sending the parent id always fails server-side.
    let targetId = phero?.dataset.id || '';
    if (buyForm.classList.contains('variations_form')) {
      const vid = parseInt(buyForm.querySelector('input.variation_id')?.value, 10) || 0;
      if (!vid) {
        e.preventDefault();
        window.digistoreToast?.('Please select your options', 'fa-circle-question');
        buyForm.querySelector('select')?.focus();
        return;
      }
      targetId = String(vid);
    }
    e.preventDefault();
    const btn = $('#btnProductAdd');
    btn?.classList.add('is-loading');
    if (btn) btn.disabled = true;
    const url = (window.digistoreData?.homeUrl || '/') + '?wc-ajax=add_to_cart';
    const body = new FormData(buyForm);
    body.set('product_id', targetId);
    fetch(url, { method: 'POST', body, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        if (!res || res.error || !res.fragments) throw new Error('add-failed');
        applyWcFragments(res);
        if (window.jQuery) {
          window.jQuery(document.body).trigger('added_to_cart', [res.fragments, res.cart_hash || '', btn ? window.jQuery(btn) : null]);
        }
        window.digistoreToast?.('Added to cart', 'fa-cart-plus');
        const cartPanel = $('#cart');
        if (cartPanel) window.digistoreOpenPanel?.(cartPanel);
      })
      .catch(() => buyForm.submit()) // Fall back to native submit (shows WC notices).
      .finally(() => {
        if (btn) btn.disabled = false;
        btn?.classList.remove('is-loading');
      });
  });
  // Non-WooCommerce products: localStorage cart fallback (native CPT mode).
  if (buyForm && buyForm.dataset.store === 'local') {
    buyForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const title = document.querySelector('h1.phero__title, .phero h1')?.textContent?.trim() || 'Product';
      let price = (basePrice + addonPrice()) * qty;
      const item = {
        id: phero?.dataset.id || 'single-1',
        title: title,
        price, img: galMain?.src || '',
        cat: document.querySelector('.pcat')?.textContent?.trim() || 'Digital Product'
      };
      const isBuy = e.submitter && e.submitter.id === 'btnBuyNow';
      window.digistoreAddToCart?.(item);
      if (isBuy) window.location.href = window.digistoreData?.checkoutUrl || '/checkout/';
    });
  }
  // Mobile bar triggers the main form or scrolls to the buy box for option selection.
  $('#mbarBtn')?.addEventListener('click', () => {
    const simpleBtn = $('#btnProductAdd');
    if (simpleBtn) { simpleBtn.click(); return; }
    const nativeBtn = $('.buybox .single_add_to_cart_button');
    if (nativeBtn && !nativeBtn.classList.contains('disabled') && !nativeBtn.disabled) {
      nativeBtn.click();
    } else {
      $('#buyBox')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  /* ============================================================
     STICKY TABBAR SCROLLSPY
     ============================================================ */
  const tabLinks = $$('#tabbar .tlink');
  const sections = tabLinks.map(a => $(a.getAttribute('href'))).filter(Boolean);
  if (tabLinks.length && sections.length && 'IntersectionObserver' in window) {
    const spy = new IntersectionObserver(es => {
      es.forEach(e => {
        if (e.isIntersecting) {
          tabLinks.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + e.target.id));
          $('.tlink.active')?.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior: 'smooth' });
        }
      });
    }, { rootMargin: '-150px 0px -65% 0px', threshold: 0 });
    sections.forEach(s => spy.observe(s));
  }

  /* ============================================================
     MOBILE BAR (class .on matches CSS)
     ============================================================ */
  const mbar = $('#mbar');
  const buyBox = $('#buyBox');
  if (mbar && buyBox) {
    const check = () => {
      // Must mirror CSS: .mbar is displayed at max-width:1024px (product.css).
      if (!window.matchMedia('(max-width: 1024px)').matches) { mbar.classList.remove('on'); return; }
      mbar.classList.toggle('on', buyBox.getBoundingClientRect().bottom < 0);
    };
    window.addEventListener('scroll', check, { passive: true });
    window.addEventListener('resize', check);
    check();
  }

  /* ============================================================
     FAQ ACCORDIONS (product + global fallback)
     ============================================================ */
  $$('#faq .acc').forEach(acc => {
    const q = $('.acc__q', acc), a = $('.acc__a', acc);
    if (!q || !a) return;
    q.addEventListener('click', () => {
      const open = acc.classList.contains('on');
      $$('#faq .acc').forEach(o => {
        o.classList.remove('on');
        $('.acc__a', o).style.maxHeight = null;
        $('.acc__q', o)?.setAttribute('aria-expanded', 'false');
      });
      if (!open) {
        acc.classList.add('on');
        a.style.maxHeight = a.scrollHeight + 'px';
        q.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* ============================================================
     HELPFUL VOTES + RATING BARS + SHARE
     ============================================================ */
  $$('[data-h], .helpful').forEach(b => {
    if (b.dataset.hBound) return;
    b.dataset.hBound = '1';
    b.addEventListener('click', () => {
      const n = b.querySelector('span');
      const on = b.classList.toggle('on');
      if (n && /^\d+$/.test(n.textContent.trim())) n.textContent = +n.textContent + (on ? 1 : -1);
      b.querySelector('i')?.classList.replace(on ? 'fa-regular' : 'fa-solid', on ? 'fa-solid' : 'fa-regular');
    });
  });

  if ('IntersectionObserver' in window) {
    const bars = $('.rsum');
    if (bars) {
      const bio = new IntersectionObserver(es => es.forEach(e => {
        if (e.isIntersecting) {
          $$('.bar__f', e.target).forEach(f => { f.style.width = f.dataset.w + '%'; });
          bio.unobserve(e.target);
        }
      }), { threshold: 0.4 });
      bio.observe(bars);
    }
  }

  $('#copyLink')?.addEventListener('click', e => {
    e.preventDefault();
    navigator.clipboard?.writeText(window.location.href);
    window.digistoreToast?.('Link copied to clipboard', 'fa-link');
  });

  /* ============================================================
     SCROLL REVEAL (all reveal elements on product pages)
     ============================================================ */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }), { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    $$('.rv').forEach(el => io.observe(el));
  } else {
    $$('.rv').forEach(el => el.classList.add('in'));
  }
})();
