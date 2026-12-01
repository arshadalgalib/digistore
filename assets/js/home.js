/**
 * DigiStore — Homepage Interactivity
 * Category filter, pricing toggle, FAQ accordion, testimonials, marquee, scroll reveal
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];

  /* ============================================================
     PRODUCT CATEGORY FILTERING
     ============================================================ */
  const filterBtns = $$('.p-filter');
  const productCards = $$('#prodGrid .card.product, .grid-p .card.product');

  if (filterBtns.length && productCards.length) {
    filterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const cat = btn.dataset.cat;
        productCards.forEach(card => {
          const cardCats = String(card.dataset.cat || '').trim().split(/\s+/).filter(Boolean);
          const match = cat === 'all' || cardCats.includes(cat);
          if (match) {
            card.style.display = '';
            setTimeout(() => {
              card.style.opacity = '1';
              card.style.transform = 'translateY(0)';
            }, 10);
          } else {
            card.style.opacity = '0';
            card.style.transform = 'translateY(10px)';
            setTimeout(() => {
              card.style.display = 'none';
            }, 200);
          }
        });
      });
    });
  }

  /* ============================================================
     PRICING MONTHLY / ANNUAL TOGGLE
     ============================================================ */
  const sw = $('#sw');
  if (sw) {
    let yearly = false;
    const lblM = $('#lblM');
    const lblY = $('#lblY');
    const priceVals = $$('.plan__price .v');
    const billTexts = $$('[data-bill]');

    sw.addEventListener('click', () => {
      yearly = !yearly;
      sw.classList.toggle('on', yearly);
      sw.setAttribute('aria-checked', yearly ? 'true' : 'false');
      if (lblM) lblM.classList.toggle('on', !yearly);
      if (lblY) lblY.classList.toggle('on', yearly);

      priceVals.forEach(v => {
        v.style.opacity = '0';
        v.style.transform = 'translateY(-8px)';
        setTimeout(() => {
          v.textContent = yearly ? v.dataset.y : v.dataset.m;
          v.style.opacity = '1';
          v.style.transform = 'none';
        }, 180);
      });

      billTexts.forEach(b => {
        b.textContent = yearly ? 'Billed annually · 2 months free' : 'Billed monthly';
      });
    });
  }

  /* ============================================================
     FAQ ACCORDION
     ============================================================ */
  const accs = $$('.acc');
  accs.forEach(acc => {
    const q = $('.acc__q', acc);
    const a = $('.acc__a', acc);
    if (!q || !a) return;
    if (acc.classList.contains('on')) {
      a.style.maxHeight = a.scrollHeight + 'px';
      q.setAttribute('aria-expanded', 'true');
    }

    q.addEventListener('click', () => {
      const isOpen = acc.classList.contains('on');
      // Close other accordions in the same container
      accs.forEach(other => {
        if (other !== acc) {
          other.classList.remove('on');
          const otherA = $('.acc__a', other);
          const otherQ = $('.acc__q', other);
          if (otherA) otherA.style.maxHeight = null;
          if (otherQ) otherQ.setAttribute('aria-expanded', 'false');
        }
      });

      if (!isOpen) {
        acc.classList.add('on');
        a.style.maxHeight = a.scrollHeight + 'px';
        q.setAttribute('aria-expanded', 'true');
      } else {
        acc.classList.remove('on');
        a.style.maxHeight = null;
        q.setAttribute('aria-expanded', 'false');
      }
    });
  });
  if (accs.length) {
    window.addEventListener('resize', () => {
      accs.forEach(acc => {
        if (!acc.classList.contains('on')) return;
        const a = $('.acc__a', acc);
        if (a) a.style.maxHeight = a.scrollHeight + 'px';
      });
    }, { passive: true });
  }

  /* ============================================================
     TESTIMONIALS CAROUSEL
     ============================================================ */
  const trail = $('#trail');
  const tNext = $('#tNext');
  const tPrev = $('#tPrev');
  if (trail && tNext && tPrev) {
    const getStep = () => (trail.querySelector('.tcard')?.offsetWidth || 380) + 20;
    const syncTrailBtns = () => {
      const maxScroll = Math.max(0, trail.scrollWidth - trail.clientWidth - 4);
      tPrev.disabled = trail.scrollLeft <= 4;
      tNext.disabled = trail.scrollLeft >= maxScroll;
    };
    tNext.addEventListener('click', () => trail.scrollBy({ left: getStep(), behavior: 'smooth' }));
    tPrev.addEventListener('click', () => trail.scrollBy({ left: -getStep(), behavior: 'smooth' }));
    trail.addEventListener('scroll', syncTrailBtns, { passive: true });
    window.addEventListener('resize', syncTrailBtns, { passive: true });
    syncTrailBtns();
  }

  /* ============================================================
     PRODUCT IMAGE FADE-IN (cards use opacity:0 until loaded)
     ============================================================ */
  const revealImg = (img) => img.classList.add('is-loaded');
  $$('.product__media img').forEach(img => {
    if (img.complete && img.naturalWidth > 0) {
      revealImg(img);
    } else {
      img.addEventListener('load', () => revealImg(img), { once: true });
      img.addEventListener('error', () => revealImg(img), { once: true });
    }
  });

  /* ============================================================
     MARQUEE SEAMLESS LOOP
     ============================================================ */
  const marq = $('#marq');
  if (marq) {
    marq.innerHTML += marq.innerHTML;
  }

  /* ============================================================
     SCROLL REVEAL OBSERVER
     ============================================================ */
  const rvElements = $$('.rv');
  if ('IntersectionObserver' in window && rvElements.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    rvElements.forEach(el => io.observe(el));
  } else {
    rvElements.forEach(el => el.classList.add('in'));
  }

  /* ============================================================
     ANIMATED STATS COUNTER
     ============================================================ */
  const counters = $$('[data-count]');
  if ('IntersectionObserver' in window && counters.length) {
    const countObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const target = parseInt(el.dataset.count, 10);
          const suffix = el.dataset.suffix || '';
          const prefix = el.dataset.prefix || '';
          const duration = 1400;
          const start = performance.now();

          const update = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const val = Math.floor(progress * target);
            el.textContent = `${prefix}${val.toLocaleString()}${suffix}`;
            if (progress < 1) requestAnimationFrame(update);
            else el.textContent = `${prefix}${target.toLocaleString()}${suffix}`;
          };
          requestAnimationFrame(update);
          countObserver.unobserve(el);
        }
      });
    }, { threshold: 0.2 });

    counters.forEach(c => countObserver.observe(c));
  }

  /* ============================================================
     WISHLIST TOGGLE (LOCALSTORAGE)
     ============================================================ */
  const WISH_KEY = 'digistore_wishlist';
  let wishlist = [];
  try {
    wishlist = JSON.parse(localStorage.getItem(WISH_KEY) || '[]');
  } catch (e) {
    wishlist = [];
  }

  const updateWishlistButtons = () => {
    $$('[data-wish]').forEach(btn => {
      const card = btn.closest('.card.product');
      const id = btn.dataset.wish || card?.dataset.id;
      const isSaved = wishlist.includes(String(id));
      const ico = btn.querySelector('i');
      if (ico) {
        ico.className = isSaved ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
        ico.style.color = isSaved ? '#EC4899' : '';
      }
    });
  };

  document.addEventListener('click', (e) => {
    const wishBtn = e.target.closest('[data-wish]');
    if (wishBtn) {
      e.preventDefault();
      const card = wishBtn.closest('.card.product');
      const id = String(wishBtn.dataset.wish || card?.dataset.id || '1');
      const title = card?.querySelector('.product__title')?.textContent || 'Product';

      if (wishlist.includes(id)) {
        wishlist = wishlist.filter(x => x !== id);
        if (window.digistoreToast) window.digistoreToast(`Removed ${title} from wishlist`, 'fa-heart-crack');
      } else {
        wishlist.push(id);
        if (window.digistoreToast) window.digistoreToast(`Saved ${title} to wishlist!`, 'fa-heart');
      }
      try {
        localStorage.setItem(WISH_KEY, JSON.stringify(wishlist));
      } catch (err) {}
      // Sync to profile when signed in (server wishlist).
      if (window.digistoreData?.userId && window.digistoreData?.ajaxUrl) {
        const fd = new FormData();
        fd.append('action', 'digistore_wishlist_sync');
        fd.append('nonce', window.digistoreAccount?.nonce || window.digistoreData.nonce);
        wishlist.forEach(v => fd.append('ids[]', v));
        fetch(window.digistoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(() => {});
      }
      updateWishlistButtons();
    }
  });

  updateWishlistButtons();

  /* ============================================================
     NEWSLETTER FORM SUBMISSION (wired to real digistore_subscribe AJAX)
     ============================================================ */
  const nl = $('#nl');
  if (nl) {
    nl.addEventListener('submit', (e) => {
      e.preventDefault();
      const input = nl.querySelector('input[type="email"]');
      const btn = nl.querySelector('[type="submit"]');
      const email = input ? input.value.trim() : '';
      if (!email) return;
      if (window.digistoreData?.ajaxUrl && window.digistoreData?.nonce) {
        if (btn) btn.disabled = true;
        const fd = new FormData();
        fd.append('action', 'digistore_subscribe');
        fd.append('nonce', window.digistoreData.nonce);
        fd.append('email', email);
        fetch(window.digistoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(r => r.json())
          .then(res => {
            if (btn) btn.disabled = false;
            if (res && res.success) {
              window.digistoreToast?.(res.data?.message || 'Thank you for subscribing!', 'fa-circle-check');
              if (input) input.value = '';
            } else {
              window.digistoreToast?.(res?.data?.message || 'Please enter a valid email address.', 'fa-circle-exclamation');
            }
          })
          .catch(() => {
            if (btn) btn.disabled = false;
            window.digistoreToast?.('Could not subscribe right now. Please try again.', 'fa-circle-exclamation');
          });
      }
    });
  }

})();
