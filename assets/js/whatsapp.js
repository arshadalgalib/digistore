/**
 * DigiStore — Floating WhatsApp widget controller.
 * Dependency-free. Card open/close, teaser, badge, auto-open,
 * click-outside collapse, Esc handling and localStorage state.
 */
(function () {
  'use strict';

  var widget = document.getElementById('waWidget');
  if (!widget) return;

  var btn      = document.getElementById('waBtn');
  var card     = document.getElementById('waCard');
  var closeBtn = document.getElementById('waClose');
  var teaser   = document.getElementById('waTeaser');

  // Direct-link mode (contact card disabled): nothing to toggle.
  if (!card || !btn || btn.tagName !== 'BUTTON') return;

  var KEY = 'digistore_wa_state';
  var state = { closed: false, read: false };
  try {
    var stored = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (stored && typeof stored === 'object') {
      if (stored.closed) state.closed = true;
      if (stored.read) state.read = true;
    }
  } catch (e) {}

  function save() {
    try {
      localStorage.setItem(KEY, JSON.stringify(state));
    } catch (e) {}
  }

  function markRead() {
    if (!state.read) {
      state.read = true;
      save();
    }
    widget.classList.add('wa-read');
  }

  function isOpen() {
    return !card.hidden;
  }

  function open(auto) {
    if (isOpen()) return;
    card.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    markRead();
    // Never steal focus on auto-open; only on deliberate user action.
    if (!auto && closeBtn) closeBtn.focus();
  }

  function refocusButton() {
    if (card.contains(document.activeElement)) btn.focus();
  }

  function close(persist) {
    if (!isOpen()) return;
    card.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (persist) {
      state.closed = true;
      save();
    }
    refocusButton();
  }

  btn.addEventListener('click', function () {
    if (isOpen()) close(false);
    else open(false);
  });

  if (teaser) {
    teaser.addEventListener('click', function () {
      open(false);
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      close(true);
    });
  }

  // Collapse when clicking / tapping outside the widget.
  document.addEventListener('click', function (e) {
    if (isOpen() && !e.target.closest('#waWidget')) close(false);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen()) close(false);
  });

  // Restore read state (hides badge + teaser) without reopening.
  if (state.read) widget.classList.add('wa-read');

  // Timed auto-open: skipped when the visitor already dismissed the card.
  var delay = parseInt(widget.getAttribute('data-auto-open') || '0', 10);
  if (delay > 0 && !state.closed) {
    window.setTimeout(function () {
      if (!isOpen()) open(true);
    }, delay * 1000);
  }
})();
