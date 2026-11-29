/* DigiStore Refund Request Center — staff admin JS (confirmations only; writes go through admin-post.php) */
(function($) {
    'use strict';
    $(document).on('submit', '.dsr-admin form[data-confirm], .dsr-admin form:has([data-confirm])', function(e) {
        var btn = $(this).find('[data-confirm]').first();
        var msg = btn.length ? btn.attr('data-confirm') : null;
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
            return false;
        }
    });
    $(document).on('click', '.dsr-admin [data-confirm]', function(e) {
        var msg = $(this).attr('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    });
})(jQuery);
