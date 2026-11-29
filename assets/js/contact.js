/* ==========================================================================
   DigiStore — Contact page (assets/js/contact.js)
   Subject pills, captcha refresh, validation + AJAX submit, success state,
   WhatsApp link recompute, FAQ accordion, newsletter.
   Globals from main.js used as-is: window.digistoreToast, .rv observer.
   ========================================================================== */
(function () {
	'use strict';

	var cfg = window.digistoreContact || {};
	var i18n = cfg.i18n || {};
	var toks = cfg.tokens || {};
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

	function toast(msg, ok) {
		if (typeof window.digistoreToast === 'function') {
			window.digistoreToast(msg, ok === false ? 'fa-triangle-exclamation' : 'fa-circle-check', ok === false ? 'err' : 'ok');
		}
	}

	function fill(str, map) {
		return String(str == null ? '' : str).replace(/\{\{(\w+)\}\}/g, function (m, k) {
			return map[k] != null ? map[k] : m;
		});
	}

	function setErr(el, msg) {
		if (!el) { return; }
		el.textContent = msg || '';
		el.classList.toggle('show', !!msg);
		var field = el.closest('.field');
		if (field) { field.classList.toggle('err', !!msg); }
	}

	function clearErrors(form) {
		$$('.errtxt', form).forEach(function (e) { e.textContent = ''; e.classList.remove('show'); });
		$$('.field.err', form).forEach(function (e) { e.classList.remove('err'); });
	}

	/* ------------------------------------------------------------------
	   Tokens shared by placeholders / counter / WhatsApp message
	   ------------------------------------------------------------------ */
	function tokenMap() {
		var subjSel = $('#subject');
		var prodSel = $('#product_id');
		var orderSel = $('#order_id');
		var pill = $('.sub-pill.on');
		var slug = subjSel ? subjSel.value : '';
		var label = '';
		if (pill) {
			var lab = pill.querySelector('span');
			label = lab ? lab.textContent.trim() : '';
		}
		if (!label && slug && cfg.subjects && cfg.subjects[slug]) {
			label = cfg.subjects[slug];
		}
		var map = {
			subject: label,
			subject_label: label,
			order: orderSel && orderSel.value ? orderSel.value : (($('#orderRef') && $('#orderRef').value) || ''),
			order_number: orderSel && orderSel.value && orderSel.options[orderSel.selectedIndex] ? orderSel.options[orderSel.selectedIndex].text : '',
			product_name: prodSel && prodSel.value && prodSel.options[prodSel.selectedIndex] ? prodSel.options[prodSel.selectedIndex].text : '',
			page_url: (cfg.pageUrl || window.location.href),
			count: '0',
			max: String(cfg.msgMax || 2000)
		};
		return map;
	}

	function fillTemplate(str) {
		return String(str || '').replace(/\{(\w+)\}/g, function (m, k) {
			var v = tokenMap()[k];
			return v != null && v !== '' ? v : m;
		});
	}

	/* ------------------------------------------------------------------
	   WhatsApp link (kept in sync with selected subject / order / product)
	   ------------------------------------------------------------------ */
	function updateWa() {
		var wa = $('#cWa');
		if (!wa || !cfg.wa || !cfg.wa.base) { return; }
		var href = fill(cfg.wa.template || '', tokenMap());
		wa.href = cfg.wa.base + (href ? '?text=' + encodeURIComponent(href) : '');
	}

	/* ------------------------------------------------------------------
	   Subject pills
	   ------------------------------------------------------------------ */
	var subInput = $('#subject');
	$$('.sub-pill').forEach(function (pill) {
		pill.addEventListener('click', function () {
			$$('.sub-pill').forEach(function (p) { p.classList.remove('on'); p.setAttribute('aria-pressed', 'false'); });
			pill.classList.add('on');
			pill.setAttribute('aria-pressed', 'true');
			if (subInput) { subInput.value = pill.getAttribute('data-sub') || ''; }
			setErr($('#subjectErr'), '');
			updateWa();
			var msg = $('#message');
			if (msg) { msg.placeholder = fillTemplate(msg.getAttribute('data-ph') || msg.placeholder); }
		});
	});

	/* ------------------------------------------------------------------
	   Character counter + timestamp + dependent selects
	   ------------------------------------------------------------------ */
	var msg = $('#message');
	var counter = $('#charCount');
	if (msg) {
		if (!msg.getAttribute('data-ph')) { msg.setAttribute('data-ph', msg.placeholder); }
		msg.placeholder = fillTemplate(msg.getAttribute('data-ph'));
		var maxLen = parseInt(cfg.msgMax, 10) || parseInt(msg.getAttribute('maxlength'), 10) || 2000;
		var fmt = toks.counter || i18n.counter || '{count}/{max}';
		var tick = function () {
			var len = msg.value.length;
			if (len > maxLen) { msg.value = msg.value.slice(0, maxLen); len = maxLen; }
			if (counter) {
				counter.textContent = String(fmt)
					.replace('{count}', String(len))
					.replace('{max}', String(maxLen));
				counter.style.color = len >= maxLen ? 'var(--red-500,#EF4444)' : '';
			}
		};
		msg.addEventListener('input', tick);
		tick();
	}
	if (counter && cfg.showCounter === false) { counter.style.display = 'none'; }
	var tsInput = $('#hp_ts');
	if (tsInput) { tsInput.value = String(Date.now()); }

	['order_id', 'product_id'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) {
			el.addEventListener('change', function () {
				updateWa();
				if (msg) { msg.placeholder = fillTemplate(msg.getAttribute('data-ph') || ''); }
			});
		}
	});
	updateWa();

	/* ------------------------------------------------------------------
	   Captcha refresh
	   ------------------------------------------------------------------ */
	function refreshCaptcha(silent) {
		var box = $('#captchaBox');
		if (!box || !cfg.url || !cfg.actionCaptcha) { return Promise.resolve(); }
		return fetch(cfg.url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			credentials: 'same-origin',
			body: 'action=' + encodeURIComponent(cfg.actionCaptcha) + '&nonce=' + encodeURIComponent(cfg.nonce || '')
		})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success || !res.data) { return; }
				var a = $('#capA'), b = $('#capB'), tok = $('#captcha_token'), ans = $('#captchaAns');
				if (a) { a.textContent = res.data.a; }
				if (b) { b.textContent = res.data.b; }
				if (tok) { tok.value = res.data.token; }
				if (ans) { ans.value = ''; }
				setErr($('#captchaErr'), '');
				if (!silent) { toast(i18n.newQ || 'New question loaded.'); }
			})
			.catch(function () {
				if (!silent) { toast(i18n.netError || 'Network error. Please retry.', false); }
			});
	}

	var refreshBtn = $('#refreshCap');
	if (refreshBtn) {
		refreshBtn.addEventListener('click', function () { refreshCaptcha(false); });
	}

	/* ------------------------------------------------------------------
	   Client-side validation
	   ------------------------------------------------------------------ */
	function validate(form) {
		clearErrors(form);
		var ok = true;
		var first = null;
		var fail = function (input, errEl, message) {
			ok = false;
			setErr(errEl, message);
			if (input) { input.classList.add('err'); }
			if (!first) { first = input || errEl || $('.sub-pill'); }
		};

		var v = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; };

		if (v('fname').length < 2) { fail($('#fname'), $('#fnameErr'), i18n.errFirst || 'Please enter your first name.'); }
		if (v('lname').length < 2) { fail($('#lname'), $('#lnameErr'), i18n.errLast || 'Please enter your last name.'); }

		var email = v('email');
		if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
			fail($('#email'), $('#emailErr'), i18n.errEmail || 'Please enter a valid e-mail address.');
		}

		if (!subInput || !subInput.value) {
			fail($('.sub-pill'), $('#subjectErr'), i18n.errSubject || 'Please choose what your message is about.');
		}

		var minLen = parseInt(cfg.msgMin, 10) || 10;
		var msgLen = msg ? msg.value.trim().length : 0;
		if (msgLen < minLen) {
			fail(msg, $('#messageErr'), i18n.errMsg || ('Please write a message (at least ' + minLen + ' characters).'));
		}

		var agree = $('#agreePrivacy');
		if (agree && !agree.checked) {
			fail(null, $('#privacyErr'), i18n.errPrivacy || 'Please accept the privacy policy to continue.');
		}
		var ans = $('#captchaAns');
		if (ans && !ans.value.trim()) {
			fail(ans, $('#captchaErr'), i18n.errCaptcha || 'Please solve the math question.');
		}

		/* Time-based spam check (mirrors the server rule). */
		var started = parseInt(tsInput && tsInput.value, 10) || 0;
		var minMs = (parseInt(cfg.minSeconds, 10) || 0) * 1000;
		if (started && minMs && Date.now() - started < minMs) {
			ok = false;
			toast(i18n.errSlow || 'That was too fast — please take a moment and try again.', false);
			if (!first) { first = msg; }
		}

		if (first && first.focus) { try { first.focus(); } catch (e) {} }
		return ok;
	}

	/* ------------------------------------------------------------------
	   Error key -> field mapping (server "errors" object)
	   ------------------------------------------------------------------ */
	var errMap = {
		first_name: ['#fname', '#fnameErr'],
		last_name: ['#lname', '#lnameErr'],
		email: ['#email', '#emailErr'],
		phone: ['#phone', '#phoneErr'],
		subject: [null, '#subjectErr'],
		message: ['#message', '#messageErr'],
		privacy: [null, '#privacyErr'],
		captcha: ['#captchaAns', '#captchaErr'],
		order_id: ['#order_id', null],
		product_id: ['#product_id', null]
	};

	function showServerErrors(errors) {
		Object.keys(errors || {}).forEach(function (key) {
			var pair = errMap[key];
			if (!pair) { return; }
			if (pair[0]) { var inp = $(pair[0]); if (inp) { inp.classList.add('err'); } }
			if (pair[1]) { setErr($(pair[1]), errors[key]); }
		});
	}

	/* ------------------------------------------------------------------
	   Submit (AJAX)
	   ------------------------------------------------------------------ */
	var form = $('#cform');
	var progress = $('#progress');
	var bar = $('#progressBar');
	var submitBtn = $('#submitBtn');
	var progressTimer = null;

	function startProgress() {
		if (!progress || !bar) { return; }
		progress.hidden = false;
		bar.style.width = '8%';
		clearInterval(progressTimer);
		var steps = [22, 38, 52, 64, 73, 80, 85];
		var i = 0;
		progressTimer = setInterval(function () {
			if (i < steps.length) { bar.style.width = steps[i++] + '%'; }
		}, 420);
	}

	function stopProgress(success) {
		if (!progress || !bar) { return; }
		clearInterval(progressTimer);
		if (success) {
			bar.style.width = '100%';
			setTimeout(function () { progress.hidden = true; bar.style.width = '0'; }, 500);
		} else {
			progress.hidden = true;
			bar.style.width = '0';
		}
	}

	function endSending() {
		if (submitBtn) {
			submitBtn.removeAttribute('disabled');
			var lbl = submitBtn.querySelector('span');
			if (lbl) { lbl.textContent = cfg.btnLabel || lbl.textContent; }
		}
	}

	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (submitBtn && submitBtn.hasAttribute('disabled')) { return; }

			/* _ts is stamped at page load. The server rejects submissions that
			   are too fast (< min_seconds) AND stale ones (> 5 minutes), so a
               long-open tab gets its stamp safely re-based before sending. */
			var started = parseInt(tsInput && tsInput.value, 10) || 0;
			var minMs = (parseInt(cfg.minSeconds, 10) || 0) * 1000;
			if (tsInput && started && Date.now() - started > 5 * 60000) {
				tsInput.value = String(Date.now() - minMs - 1500);
			}

			if (!validate(form)) {
				toast(i18n.errFix || 'Please check the highlighted fields.', false);
				return;
			}

			if (submitBtn) {
				submitBtn.setAttribute('disabled', 'disabled');
				var lbl = submitBtn.querySelector('span');
				if (lbl) {
					if (!cfg.btnLabel) { cfg.btnLabel = lbl.textContent; }
					lbl.textContent = i18n.sending || 'Sending…';
				}
			}
			startProgress();

			var fd = new FormData(form);
			fd.set('action', cfg.action || 'digistore_contact_submit');
			fd.set('nonce', cfg.nonce || '');

			fetch(cfg.url, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success && res.data) {
						stopProgress(true);
						renderSuccess(res.data);
						toast(res.data.message || i18n.toastSent || 'Message sent!', true);
						return;
					}
					stopProgress(false);
					endSending();
					var data = (res && res.data) || {};
					if (data.code === 'captcha') {
						showServerErrors(data.errors);
						refreshCaptcha(true);
					} else {
						showServerErrors(data.errors);
					}
					toast(data.message || i18n.errFix || 'Something went wrong. Please try again.', false);
				})
				.catch(function () {
					stopProgress(false);
					endSending();
					toast(i18n.netError || 'Network error. Please try again.', false);
				});
		});
	}

	/* ------------------------------------------------------------------
	   Success state (+ copy ref / send another)
	   ------------------------------------------------------------------ */
	function renderSuccess(data) {
		var card = $('#formcard');
		if (!card) { return; }
		// Server already escapes and substitutes tokens in data.html; never re-interpolate raw fields into innerHTML.
		card.innerHTML = data.html || '';
		card.scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	document.addEventListener('click', function (e) {
		var copyBtn = e.target.closest && e.target.closest('#copyRef');
		if (copyBtn) {
			var refEl = $('#refCode');
			var code = refEl ? refEl.textContent.trim() : '';
			if (!code) { return; }
			var done = function () { toast(i18n.copied || 'Reference number copied!', true); };
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(code).then(done).catch(function () { legacyCopy(code, done); });
			} else {
				legacyCopy(code, done);
			}
			return;
		}
		var again = e.target.closest && e.target.closest('#sendAnother');
		if (again) {
			e.preventDefault();
			window.location.reload();
		}
	});

	function legacyCopy(text, cb) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		try { document.execCommand('copy'); cb(); } catch (err) {}
		document.body.removeChild(ta);
	}

	/* ------------------------------------------------------------------
	   FAQ accordion (one open per list, aria-managed)
	   ------------------------------------------------------------------ */
	$$('.acc__q').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var item = btn.closest('.acc');
			if (!item) { return; }
			var panel = item.querySelector('.acc__a');
			var isOpen = item.classList.contains('open');

			$$('.acc.open').forEach(function (other) {
				if (other === item) { return; }
				other.classList.remove('open');
				var op = other.querySelector('.acc__a');
				var ob = other.querySelector('.acc__q');
				if (op) { op.style.maxHeight = '0px'; }
				if (ob) { ob.setAttribute('aria-expanded', 'false'); }
			});

			item.classList.toggle('open', !isOpen);
			btn.setAttribute('aria-expanded', String(!isOpen));
			if (panel) {
				panel.style.maxHeight = isOpen ? '0px' : panel.scrollHeight + 'px';
			}
		});
	});

	window.addEventListener('resize', function () {
		$$('.acc.open .acc__a').forEach(function (p) {
			p.style.maxHeight = p.scrollHeight + 'px';
		});
	});

	/* ------------------------------------------------------------------
	   Newsletter (#nl) — only front page handles this via home.js,
	   so the contact page binds it here.
	   ------------------------------------------------------------------ */
	var nl = $('#nl');
	if (nl) {
		nl.addEventListener('submit', function (e) {
			e.preventDefault();
			var input = nl.querySelector('input[type="email"]');
			var email = input ? input.value.trim() : '';
			if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
				toast(i18n.errEmail || 'Please enter a valid e-mail address.', false);
				if (input) { input.focus(); }
				return;
			}
			var nonce = (window.digistoreData && window.digistoreData.nonce) || cfg.nonce || '';
			fetch(cfg.url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				credentials: 'same-origin',
				body: 'action=digistore_subscribe&nonce=' + encodeURIComponent(nonce) +
					'&email=' + encodeURIComponent(email)
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					var d = (res && res.data) || {};
					toast(d.message || (res && res.success ? 'Subscribed!' : 'Could not subscribe.'), !!(res && res.success));
					if (res && res.success && input) { input.value = ''; }
				})
				.catch(function () {
					toast(i18n.netError || 'Network error. Please try again.', false);
				});
		});
	}
})();
