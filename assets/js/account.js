/**
 * DigiStore — My Account: tabs, wishlist, tickets, settings (all AJAX, real data).
 */
(function () {
  'use strict';

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const acc = window.digistoreAccount || {};
  const ajax = acc.ajaxUrl || window.digistoreData?.ajaxUrl || '/wp-admin/admin-ajax.php';
  const toast = (m, i) => window.digistoreToast?.(m, i || 'fa-circle-check');
  if (!$('#accMain')) return;

  function setServerHtml(target, html) {
    if (!target) return;
    const template = document.createElement('template');
    template.innerHTML = String(html || '');
    template.content.querySelectorAll('script,style,iframe,object,embed').forEach(node => node.remove());
    template.content.querySelectorAll('*').forEach(node => {
      Array.from(node.attributes || []).forEach(attr => {
        const name = attr.name.toLowerCase();
        const value = String(attr.value || '').trim();
        if (name.indexOf('on') === 0 || name === 'style' || (['href','src','action','formaction'].includes(name) && !/^(?:https?:|mailto:|tel:|\/|#|\?)/i.test(value))) {
          node.removeAttribute(attr.name);
        }
      });
    });
    target.replaceChildren(template.content.cloneNode(true));
  }

  function post(action, data) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', acc.nonce || '');
    Object.keys(data || {}).forEach(k => {
      const v = data[k];
      if (Array.isArray(v)) v.forEach(x => fd.append(k + '[]', x));
      else fd.append(k, v);
    });
    return fetch(ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
  }

  /* ---------- Page tabs (hash) ---------- */
  function goPage(name) {
    if (!$('#pg-' + name)) return;
    $$('#accMain .acc-page').forEach(p => p.classList.toggle('active', p.id === 'pg-' + name));
    $$('[data-page]').forEach(l => l.classList.toggle('active', l.dataset.page === name));
    try { history.replaceState(null, '', '#' + name); } catch (e) {}
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-page]');
    if (link) { e.preventDefault(); goPage(link.dataset.page); return; }
    const go = e.target.closest('[data-goto]');
    if (go) { e.preventDefault(); goPage(go.dataset.goto); }
  });
  const rawHash = (location.hash || '').replace('#', '');
  const hash = rawHash.indexOf('pg-') === 0 ? rawHash.slice(3) : rawHash;
  if (hash && $('#pg-' + hash)) goPage(hash);

  /* ---------- Settings sub-tabs ---------- */
  $$('.stab').forEach(t => t.addEventListener('click', () => {
    $$('.stab').forEach(x => x.classList.remove('active'));
    $$('.stpanel').forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    $('#' + t.dataset.st)?.classList.add('active');
  }));

  /* ---------- Wishlist: merge browser list, render, remove ---------- */
  const wishGrid = $('#accWishGrid');
  function localWishlist() {
    try { return JSON.parse(localStorage.getItem('digistore_wishlist') || '[]').map(String); }
    catch (e) { return []; }
  }
  function setWishCount(n) {
    const kpi = $('#kpiWish');
    if (kpi) kpi.textContent = n;
  }
  if (wishGrid) {
    post('digistore_wishlist_get', { ids: localWishlist() }).then(res => {
      if (!res || !res.success) return;
      if (res.data.html) {
        const empty = $('#accWishEmpty');
        if (empty) empty.remove();
        // Replace grid content with merged server list (avoids duplicates).
        setServerHtml(wishGrid, res.data.html);
      }
      setWishCount(res.data.count);
      try { localStorage.setItem('digistore_wishlist', JSON.stringify(res.data.ids.map(String))); } catch (e) {}
    }).catch(() => {});
  }
  document.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-wish-del]');
    if (rm) {
      e.preventDefault();
      const pid = String(rm.dataset.wishDel);
      const next = localWishlist().filter(x => x !== pid);
      try { localStorage.setItem('digistore_wishlist', JSON.stringify(next)); } catch (err) {}
      post('digistore_wishlist_sync', { ids: next }).then(res => {
        if (res?.success) setWishCount(res.data.count);
      }).catch(() => {});
      const card = rm.closest('.wcard');
      if (card) {
        card.style.opacity = '0';
        setTimeout(() => { card.remove(); toast('Removed from wishlist', 'fa-heart'); }, 220);
      }
      return;
    }
  });

  /* ---------- Settings forms ---------- */
  function bindForm(id, action, extra) {
    const f = $(id);
    if (!f) return;
    f.addEventListener('submit', (e) => {
      e.preventDefault();
      const data = {};
      new FormData(f).forEach((v, k) => { data[k] = v; });
      Object.assign(data, extra || {});
      const btn = f.querySelector('[type="submit"]');
      btn.disabled = true;
      post(action, data).then(res => {
        btn.disabled = false;
        toast(res?.success ? (res.data.message || 'Saved') : (res?.data?.message || 'Save failed'), res?.success ? 'fa-circle-check' : 'fa-circle-exclamation');
        if (res?.success && res.data.redirect) location.href = res.data.redirect;
      }).catch(() => { btn.disabled = false; });
    });
  }
  bindForm('#accProfile', 'digistore_profile');
  // Password with confirm-match check (reference UX).
  const pwdForm = $('#accPassword');
  if (pwdForm) {
    pwdForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const data = {};
      new FormData(pwdForm).forEach((v, k) => { data[k] = v; });
      if ((data.confirm || '') !== (data.new || '')) {
        toast('New passwords do not match', 'fa-circle-exclamation');
        return;
      }
      delete data.confirm;
      const btn = pwdForm.querySelector('[type="submit"]');
      btn.disabled = true;
      post('digistore_password', data).then(res => {
        btn.disabled = false;
        if (res?.success) {
          if (res.data?.nonce) acc.nonce = res.data.nonce;
          if (res.data?.main_nonce && window.digistoreData) window.digistoreData.nonce = res.data.main_nonce;
          pwdForm.reset();
        }
        toast(res?.success ? (res.data.message || 'Saved') : (res?.data?.message || 'Save failed'), res?.success ? 'fa-circle-check' : 'fa-circle-exclamation');
      }).catch(() => { btn.disabled = false; });
    });
  }
  bindForm('#accBilling', 'digistore_addresses');
  bindForm('#accShipping', 'digistore_addresses');

  /* Notifications */
  $$('[data-notif]').forEach(t => t.addEventListener('click', () => {
    t.classList.toggle('on');
    t.setAttribute('aria-checked', t.classList.contains('on') ? 'true' : 'false');
    const data = {};
    $$('[data-notif]').forEach(x => { data[x.dataset.notif] = x.classList.contains('on') ? 1 : 0; });
    post('digistore_notifs', data).then(res => {
      toast(t.classList.contains('on') ? 'Notification enabled' : 'Notification disabled');
      void res;
    });
  }));

  /* Sessions */
  document.addEventListener('click', (e) => {
    const rv = e.target.closest('[data-revoke]');
    if (!rv) return;
    const tok = rv.dataset.revoke;
    post('digistore_sessions', { token: tok }).then(res => {
      if (res?.success) {
        toast(res.data.message);
        if (tok === 'all') {
          $$('#accSessions .acc-session-row[data-current="0"]').forEach(row => row.remove());
          rv.remove();
        } else {
          rv.closest('.acc-session-row')?.remove();
        }
      } else {
        toast(res?.data?.message || 'Could not revoke session', 'fa-circle-exclamation');
      }
    });
  });

  /* 2FA (coming soon notice) */
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-2fa]')) {
      e.preventDefault();
      toast('Two-factor authentication coming soon', 'fa-shield-halved');
    }
  });

  /* Delete account (masked password inline form — never uses plaintext window.prompt) */
  const delBtn = $('#accDelete');
  const delPanel = $('#accDeletePanel');
  const delCancel = $('#accDeleteCancel');
  if (delBtn && delPanel) {
    delBtn.addEventListener('click', () => {
      const opening = delPanel.hidden;
      delPanel.hidden = !opening;
      delBtn.setAttribute('aria-expanded', opening ? 'true' : 'false');
      if (opening) $('#accDeleteWord')?.focus();
    });
    delCancel?.addEventListener('click', () => {
      delPanel.hidden = true;
      delPanel.reset();
      delBtn.setAttribute('aria-expanded', 'false');
    });
    delPanel.addEventListener('submit', (e) => {
      e.preventDefault();
      const word = ($('#accDeleteWord')?.value || '').trim();
      const password = $('#accDeletePass')?.value || '';
      if (word !== 'DELETE') {
        toast('Please type DELETE in all caps to confirm.', 'fa-circle-exclamation');
        return;
      }
      if (!password) {
        toast('Please enter your current password.', 'fa-circle-exclamation');
        return;
      }
      const btn = delPanel.querySelector('[type="submit"]');
      if (btn) btn.disabled = true;
      post('digistore_delete_account', { confirm: 'DELETE', password }).then(res => {
        if (btn) btn.disabled = false;
        if (res?.success) location.href = res.data.redirect || '/';
        else toast(res?.data?.message || 'Could not delete account', 'fa-circle-exclamation');
      }).catch(() => { if (btn) btn.disabled = false; });
    });
  }

  /* Avatar upload: direct file upload for all customers (falls back cleanly when wp.media is absent) */
  function setAvatarPreview(url) {
    const prev = $('#accAvatarPrev');
    if (!prev || !url) return;
    const preview = document.createElement('img');
    preview.src = url;
    preview.width = 80;
    preview.height = 80;
    preview.style.borderRadius = '50%';
    preview.style.objectFit = 'cover';
    preview.alt = '';
    prev.replaceChildren(preview);
  }
  const avatarFile = $('#accAvatarFile');
  let frame = null;
  $('#accAvatarBtn')?.addEventListener('click', (e) => {
    e.preventDefault();
    if (typeof wp !== 'undefined' && wp.media) {
      if (frame) { frame.open(); return; }
      frame = wp.media({ title: 'Choose profile photo', multiple: false, library: { type: 'image', author: parseInt(acc.userId || '0', 10) } });
      frame.on('select', () => {
        const att = frame.state().get('selection').first().toJSON();
        post('digistore_avatar', { attachment_id: att.id }).then(res => {
          if (res?.success && res.data.url) {
            setAvatarPreview(res.data.url);
            toast('Profile photo updated');
          }
        });
      });
      frame.open();
      return;
    }
    if (avatarFile) {
      avatarFile.click();
    } else {
      toast('Photo upload unavailable', 'fa-circle-exclamation');
    }
  });
  avatarFile?.addEventListener('change', () => {
    const file = avatarFile.files && avatarFile.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
      toast('Image must be 2 MB or smaller.', 'fa-circle-exclamation');
      avatarFile.value = '';
      return;
    }
    const fd = new FormData();
    fd.append('action', 'digistore_avatar');
    fd.append('nonce', acc.nonce || '');
    fd.append('avatar_file', file);
    fetch(ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        avatarFile.value = '';
        if (res?.success && res.data.url) {
          setAvatarPreview(res.data.url);
          toast('Profile photo updated');
        } else {
          toast(res?.data?.message || 'Upload failed', 'fa-circle-exclamation');
        }
      })
      .catch(() => {
        avatarFile.value = '';
        toast('Upload failed', 'fa-circle-exclamation');
      });
  });
  $('#accAvatarClear')?.addEventListener('click', () => {
    post('digistore_avatar', { attachment_id: 0 }).then(() => location.reload());
  });
})();
