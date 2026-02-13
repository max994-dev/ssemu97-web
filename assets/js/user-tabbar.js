/**
 * User Tabbar Handler
 * Updates select values based on URL hash and handles navigation
 */
jQuery(document).ready(function($) {
    function updateSelectValues() {
        var hash = window.location.hash;
        $('.user-tab-select').each(function() {
            var $select = $(this);
            var matched = false;
            $select.find('option[value]').each(function() {
                if (hash.indexOf($(this).val()) !== -1) {
                    $select.val($(this).val());
                    matched = true;
                    return false;
                }
            });
            if (!matched) $select.val('');
        });
    }
    
    $('.user-tab-select').on('change', function() {
        var value = $(this).val();
        if (value) {
            window.location.hash = value;
        }
        $(this).val('');
    });
    
    updateSelectValues();
    $(window).on('hashchange', updateSelectValues);
});

