jQuery(document).ready(function($) {
    'use strict';

    // Initialize tabs
    if ($('.nav-tab-wrapper').length) {
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            var target = $(this).attr('href');
            
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            $('.unh-tab-content').removeClass('unh-tab-active');
            $(target).addClass('unh-tab-active');
        });
    }

    // Confirm delete actions
    $('.unh-confirm-delete').on('click', function(e) {
        if (!confirm(unhAdmin.strings.confirmDelete)) {
            e.preventDefault();
            return false;
        }
    });

    // Confirm revoke actions
    $('.unh-confirm-revoke').on('click', function(e) {
        if (!confirm(unhAdmin.strings.confirmRevoke)) {
            e.preventDefault();
            return false;
        }
    });

    // Copy to clipboard
    $('.unh-copy-btn').on('click', function() {
        var text = $(this).data('copy-text');
        navigator.clipboard.writeText(text).then(function() {
            alert('Copied to clipboard!');
        });
    });
});
