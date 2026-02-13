/**
 * User Account Dropdown Menu Handler
 * Bootstrap dropdown handles this automatically, but keeping file for any custom logic
 */

// Bootstrap dropdown handles toggle automatically via data-bs-toggle="dropdown"
// This file is kept for any future custom logic

// Close dropdown when clicking on dropdown items (delegated event)
document.addEventListener('click', function(event) {
    if (event.target.closest('.dropdown-item')) {
        // Small delay to allow navigation to happen
        setTimeout(function() {
            // Bootstrap will handle closing automatically
        }, 100);
    }
});
