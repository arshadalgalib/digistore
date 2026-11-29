/**
 * DigiStore — Product Page Options admin (repeatable rows, sorting, media).
 */
(function ($) {
	'use strict';

	function nextIndex($list) {
		let max = -1;
		$list.find('.dsp-rep-row').each(function () {
			$(this).find('input,textarea,select').each(function () {
				const m = (this.name || '').match(/\[(\d+)\]/);
				if (m && +m[1] > max) max = +m[1];
			});
		});
		return max + 1;
	}

	function blankRow(type, i) {
		const n = (name) => 'dsp[' + type + '][' + i + '][' + name + ']';
		let fields = '';
		if (type === 'highlights') {
			fields = '<label>Icon (FA class)<input type="text" name="' + n('icon') + '" value="fa-solid fa-bolt"></label>'
				+ '<label>Label<input type="text" name="' + n('label') + '" value=""></label>'
				+ '<label>Value<input type="text" name="' + n('value') + '" value=""></label>';
		} else if (type === 'features') {
			fields = '<label>Icon (FA class)<input type="text" name="' + n('icon') + '" value="fa-solid fa-star"></label>'
				+ '<label>Title<input type="text" name="' + n('title') + '" value=""></label>'
				+ '<label class="dsp-full">Description<input type="text" name="' + n('desc') + '" value=""></label>';
		} else if (type === 'specs') {
			fields = '<label>Label<input type="text" name="' + n('label') + '" value=""></label>'
				+ '<label>Value<input type="text" name="' + n('value') + '" value=""></label>';
		} else if (type === 'changelog') {
			fields = '<label>Version<input type="text" name="' + n('version') + '" value=""></label>'
				+ '<label>Date<input type="text" name="' + n('date') + '" value=""></label>'
				+ '<label>Badge<input type="text" name="' + n('badge') + '" value=""></label>'
				+ '<label class="dsp-full">Changes (one per line)<textarea name="' + n('items') + '" rows="3"></textarea></label>';
		} else if (type === 'faq') {
			fields = '<label class="dsp-full">Question<input type="text" name="' + n('q') + '" value=""></label>'
				+ '<label class="dsp-full">Answer<textarea name="' + n('a') + '" rows="2"></textarea></label>';
		}
		return '<div class="dsp-rep-row" data-type="' + type + '"><span class="dsp-drag" title="Drag to reorder">⠿</span>'
			+ '<div class="dsp-rep-fields">' + fields + '</div>'
			+ '<button type="button" class="button dsp-remove">Remove</button></div>';
	}

	$(document).on('click', '.dsp-add', function () {
		const type = $(this).data('type');
		const list = $(this).prev('.dsp-rep');
		list.append(blankRow(type, nextIndex(list)));
	});

	$(document).on('click', '.dsp-remove', function () {
		$(this).closest('.dsp-rep-row').remove();
	});

	// Tab navigation (panels only hide/show — all fields stay in the form).
	var $ppo = $('.dsp-ppo');
	if ($ppo.length) {
		var showTab = function (name) {
			if (!name || !$ppo.find('.dsp-panel[data-panel="' + name + '"]').length) {
				name = 'hero';
			}
			$ppo.find('.dsp-tab').toggleClass('is-active', false).filter('[data-tab="' + name + '"]').addClass('is-active');
			$ppo.find('.dsp-tab').attr('aria-selected', 'false').filter('[data-tab="' + name + '"]').attr('aria-selected', 'true');
			$ppo.find('.dsp-panel').removeClass('is-active').filter('[data-panel="' + name + '"]').addClass('is-active');
			try { localStorage.setItem('dsp_ppo_tab', name); } catch (e) {}
		};
		$(document).on('click', '.dsp-tab', function () {
			showTab($(this).data('tab'));
		});
		var initial = '';
		try { initial = localStorage.getItem('dsp_ppo_tab') || ''; } catch (e) {}
		showTab(initial);
	}

	$('.dsp-rep').sortable({ handle: '.dsp-drag', axis: 'y' });

	// Avatar media picker.
	let frame = null;
	$(document).on('click', '.dsp-avatar-btn', function (e) {
		e.preventDefault();
		const wrap = $(this).closest('.dsp-media');
		if (frame) { frame.open(); frame._dspWrap = wrap; return; }
		frame = wp.media({ title: 'Choose author avatar', multiple: false, library: { type: 'image' } });
		frame._dspWrap = wrap;
		frame.on('select', function () {
			const att = frame.state().get('selection').first().toJSON();
			const w = frame._dspWrap;
			w.find('.dsp-avatar-id').val(att.id);
			w.find('.dsp-avatar-prev').html('<img src="' + att.sizes.thumbnail.url + '" width="50" height="50" style="border-radius:8px">');
		});
		frame.open();
	});
	$(document).on('click', '.dsp-avatar-clear', function (e) {
		e.preventDefault();
		const wrap = $(this).closest('.dsp-media');
		wrap.find('.dsp-avatar-id').val('');
		wrap.find('.dsp-avatar-prev').empty();
	});
})(jQuery);
