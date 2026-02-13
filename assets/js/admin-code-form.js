/**
 * Admin Code Form Handler
 * Handles admin code form submission (form is in right sidebar)
 */

// Handle admin code form submission
jQuery(document).ready(function($) {
    $('#adminCodeForm').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var messageDiv = $('#adminCodeMessage');
        messageDiv.text('').removeClass('success error');
        
        $.ajax({
            url: 'mods/admin/admin_code.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                // Check if response indicates success (mods/admin_code.php returns HTML with color codes)
                if (response && typeof response === 'string') {
                    if (response.indexOf('Code accepted') !== -1 || response.indexOf('b4e673') !== -1) {
                        // Success - reload page
                        window.location.reload();
                    } else if (response.indexOf('Wrong Admin Code') !== -1 || response.indexOf('can\'t be blank') !== -1) {
                        // Error message
                        var errorMsg = response.indexOf('Wrong Admin Code') !== -1 ? 'Wrong Admin Code.' : 'Admin code can\'t be blank.';
                        messageDiv.html('<span style="color: #ef4444;">' + errorMsg + '</span>').addClass('error');
                    } else {
                        messageDiv.html('<span style="color: #ef4444;">Invalid admin code.</span>').addClass('error');
                    }
                } else {
                    messageDiv.html('<span style="color: #ef4444;">Invalid admin code.</span>').addClass('error');
                }
            },
            error: function(xhr) {
                // On error, try to reload anyway (server might redirect)
                var msg = 'An error occurred. Please try again.';
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.message) msg = response.message;
                } catch(e) {}
                messageDiv.html('<span style="color: #ef4444;">' + msg + '</span>').addClass('error');
            }
        });
    });
});

