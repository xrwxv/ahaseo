/* AHASEO Admin Scripts */
(function($) {
    'use strict';

    $(document).ready(function() {
        // Tab switching for admin pages
        $('.ahaseo-tab').on('click', function() {
            var tab = $(this).data('tab');
            $('.ahaseo-tab').removeClass('active');
            $(this).addClass('active');
            $('.ahaseo-tab-content').removeClass('active');
            $('.ahaseo-tab-content[data-tab="' + tab + '"]').addClass('active');
        });

        // Setup wizard dismiss
        $('.ahaseo-dismiss-notice').on('click', function(e) {
            e.preventDefault();
            $(this).closest('.notice').fadeOut();
        });
    });
})(jQuery);
