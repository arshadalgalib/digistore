/* DigiStore Secure Downloads — version/file repeater with media picker */
(function($) {
    'use strict';
    var box = $('#dsd-versions');
    if (!box.length) return;
    var nextIdx = box.find('.dsd-ver').length;
    box.find('.dsd-ver').each(function() {
        var n = parseInt($(this).attr('data-i'), 10);
        if (!isNaN(n) && n >= nextIdx) nextIdx = n + 1;
    });
    $('#dsd-ver-add').on('click', function() {
        var i = nextIdx++;
        var today = new Date().toISOString().slice(0, 10);
        box.append(
            '<div class="dsd-ver" data-i="' + i + '" style="border:1px solid #dcdcde;border-radius:8px;padding:12px;margin-bottom:12px">' +
            '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">' +
            '<label>Version <input type="text" name="dsd[' + i + '][version]" placeholder="1.0.0"></label>' +
            '<label>Release date <input type="date" name="dsd[' + i + '][date]" value="' + today + '"></label>' +
            '<button type="button" class="button dsd-ver-remove">Remove version</button></div>' +
            '<label style="display:block;margin-bottom:8px">Release notes<br><textarea name="dsd[' + i + '][notes]" rows="2" style="width:100%"></textarea></label>' +
            '<div class="dsd-files"></div>' +
            '<button type="button" class="button dsd-file-add">+ Add file</button></div>'
        );
    });
    box.on('click', '.dsd-ver-remove', function() {
        if (window.confirm('Remove this version?')) $(this).closest('.dsd-ver').remove();
    });
    box.on('click', '.dsd-file-add', function() {
        var ver = $(this).closest('.dsd-ver');
        var vi = ver.data('i');
        var fi = ver.find('.dsd-file').length;
        ver.find('.dsd-files').append(
            '<div class="dsd-file" style="display:flex;gap:8px;margin-bottom:6px">' +
            '<input type="hidden" class="dsd-att-id" name="dsd[' + vi + '][files][' + fi + '][att]" value="">' +
            '<input type="text" name="dsd[' + vi + '][files][' + fi + '][name]" placeholder="Display name" style="flex:1">' +
            '<button type="button" class="button dsd-pick">Choose file</button>' +
            '<button type="button" class="button dsd-file-remove">×</button></div>'
        );
    });
    box.on('click', '.dsd-file-remove', function() { $(this).closest('.dsd-file').remove(); });
    var frame;
    box.on('click', '.dsd-pick', function(e) {
        e.preventDefault();
        var row = $(this).closest('.dsd-file');
        if (frame) { frame.open(); frame._row = row; return; }
        frame = wp.media({ title: 'Choose download file', multiple: false, library: { type: '' } });
        frame._row = row;
        frame.on('select', function() {
            var att = frame.state().get('selection').first().toJSON();
            var r = frame._row || row;
            r.find('.dsd-att-id').val(att.id);
            var nameInput = r.find('input[type="text"]');
            if (nameInput.length && !nameInput.val()) nameInput.val(att.filename || att.title);
        });
        frame.open();
    });
})(jQuery);
