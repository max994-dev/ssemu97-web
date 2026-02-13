// Helper Functions
var fortumoLoaded = false;

function escapeHtml(text) {
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

function scrollSmoothly(target) {
    $('html, body').animate({
        scrollTop: target
    }, 300);
}

function initFacebook(forceInit) {
    if (typeof FB !== 'undefined' && FB.init) {
        if (forceInit) {
            FB.init({
                appId: '1453216038335759',
                xfbml: true,
                version: 'v2.8'
            });
        }
    } else {
        window.fbAsyncInit = function() {
            FB.init({
                appId: '1453216038335759',
                xfbml: true,
                version: 'v2.8'
            });
        };
        
        (function(d, s, id) {
            var js, fjs = d.getElementsByTagName(s)[0];
            if (d.getElementById(id)) return;
            js = d.createElement(s); js.id = id;
            js.src = "//connect.facebook.net/en_US/sdk.js";
            fjs.parentNode.insertBefore(js, fjs);
        }(document, 'script', 'facebook-jssdk'));
    }
}

function loadEventTimers() {
    // Load event timers functionality
    // This can be implemented as needed
}

// Load content into a tab pane - Bootstrap built-in routing
function loadTabContent($container, filePath, moduleName, tabName) {
    if (!$container || $container.data('loaded')) {
        return; // Already loaded
    }

    // Load content via AJAX
    $.get(filePath)
        .done(function (data) {
            $container.html(data);
            
            // Extract and execute all script tags from loaded content
            var $scripts = $container.find('script');
            var scriptContents = [];
            
            $scripts.each(function() {
                var $script = $(this);
                var scriptSrc = $script.attr('src');
                var scriptContent = $script.html();
                
                if (scriptSrc) {
                    // External script - load it
                    var newScript = document.createElement('script');
                    newScript.src = scriptSrc;
                    newScript.type = 'text/javascript';
                    document.head.appendChild(newScript);
                } else if (scriptContent) {
                    // Store inline scripts to execute
                    scriptContents.push(scriptContent);
                }
            });
            
            // Remove script tags from DOM before executing
            $scripts.remove();
            
            // Execute inline scripts after DOM is updated
            // Use setTimeout to ensure DOM is ready and $(function() { ... }) blocks execute
            setTimeout(function() {
                scriptContents.forEach(function(scriptContent) {
                    try {
                        // Execute script in global scope to ensure functions are accessible
                        (function() {
                            eval(scriptContent);
                        })();
                    } catch (e) {
                        console.error('Error executing script in ' + filePath + ':', e);
                    }
                });
                
                // Manually trigger jQuery ready if document is already ready
                // This ensures $(function() { ... }) blocks execute
                if (typeof $ !== 'undefined' && (document.readyState === 'complete' || document.readyState === 'interactive')) {
                    // jQuery checks if document is ready and executes immediately
                    // But we'll also manually ensure ready handlers run
                    $(function() {
                        // This will execute any $(function() { ... }) blocks that were defined in the scripts
                    });
                }
            }, 10);
            
            // Initialize Bootstrap popovers and tooltips in loaded content
            if (typeof bootstrap !== 'undefined') {
                // Initialize popovers
                $container.find('[data-bs-toggle="popover"]').each(function() {
                    try {
                        var popover = bootstrap.Popover.getOrCreateInstance(this);
                    } catch (e) {
                        console.error('Error initializing popover:', e);
                    }
                });
                
                // Initialize tooltips
                $container.find('[data-bs-toggle="tooltip"]').each(function() {
                    try {
                        var tooltip = bootstrap.Tooltip.getOrCreateInstance(this);
                    } catch (e) {
                        console.error('Error initializing tooltip:', e);
                    }
                });
            }
            
            $container.data('loaded', true);
            handleSpecialCases(moduleName, tabName);
        })
        .fail(function (xhr, status, error) {
            $container.html('<div class="alert alert-danger">Error loading ' + escapeHtml(moduleName + '/' + tabName) + ': ' + escapeHtml(error) + '</div>');
            console.error('Failed to load:', filePath, status, error);
        });
}

// Handle Bootstrap tab shown event - Bootstrap built-in routing
// ==========================================
// NEW URL-BASED NAVIGATION SYSTEM
// ==========================================

// Ensure Bootstrap dropdowns are always initialized
$(document).ready(function() {
    // Initialize all dropdowns
    if (typeof bootstrap !== 'undefined') {
        var dropdownElementList = [].slice.call(document.querySelectorAll('[data-bs-toggle="dropdown"]'));
        dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
    }
});
            
// jQuery plugin for handling form submission via AJAX
$.fn.sendAjaxRequestOnSubmit = function(options) {
    return this.each(function() {
        var $form = $(this);
        
        // Prevent multiple bindings
        if ($form.data('ajaxSubmitBound')) {
            return;
        }
        $form.data('ajaxSubmitBound', true);
        
        $form.on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formAction = $form.attr('action') || window.location.href;
            
            // Handle different option formats
            var callback, prepareData;
            
            if (typeof options === 'function') {
                // Simple callback function
                callback = options;
                prepareData = function() {
                    return $form.serialize();
                };
            } else if (typeof options === 'object') {
                // Options object
                callback = options.callback || function() {};
                prepareData = options.prepareData || function() {
                    return $form.serialize();
                };
            } else {
                // Default: just serialize form
                callback = function() {};
                prepareData = function() {
                    return $form.serialize();
                };
            }
            
            // Prepare data
            var data = prepareData.call($form);
            
            // Convert array to query string if needed
            if (Array.isArray(data)) {
                data = $.param(data);
            }
            
            // Send AJAX request
            $.ajax({
                url: formAction,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    // Parse JSON if it's a string
                    if (typeof response === 'string') {
                        try {
                            response = $.parseJSON(response);
                        } catch (e) {
                            console.error('Error parsing JSON response:', e);
                            return;
                        }
                    }
                    // Call callback with form context
                    callback.call($form, response);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX form submission error:', error);
                    if (callback) {
                        callback.call($form, {
                            code: 'error',
                            message: 'An error occurred: ' + error
                        });
                    }
                }
            });
        });
    });
};

// Get character select dropdown - common utility function
function getCharacterSelect(filePath, additionalData) {
    var postData = { submit: 'getCharacterSelect' };
    if (additionalData) {
        $.extend(postData, additionalData);
    }
    $.post(filePath, postData, function(data) {
        if (data.characterSelect) {
            $('#characterSelect').html(data.characterSelect);
            // Ensure select has form-select class
            $('#characterSelect select').addClass('form-select');
        }
    }, 'json');
}

// Reload user credits in header and dropdown
function reloadUserCredits() {
    $.post('mods/user/userCredits.php', function(data) {
        data = $.parseJSON(data);
        if (data.credits !== undefined) {
            $('#headerCredits').html(data.credits);
            $('#dropdownCredits').html(data.credits);
        }
    });
}

// Reload user items in bank (for dropdown display)
function reloadUserItemsInBank() {
    $.get('mods/user/userItemsInBank.php', function(data) {
        if (data && Array.isArray(data)) {
            data.forEach(function(item) {
                // Update dropdown items (e.g., #dropdownJewels, #dropdownScrap, etc.)
                var selector = '#dropdown' + item.key;
                if ($(selector).length) {
                    $(selector).html(item.count);
                }
            });
        }
    }, 'json');
}

// Initialize vault tooltips - common function for all vault implementations
// Converts custom data-popup to Bootstrap tooltips
function initVaultTooltips() {
    if (typeof bootstrap === 'undefined') {
        return;
    }
    
    // Handle all item-info elements (vault slots and standalone)
    $('.item-info').each(function () {
        var $itemInfo = $(this);
        var popupData = $itemInfo.data('popup');
        
        if (!popupData || !popupData.data) {
            return;
        }

        // Remove any existing Bootstrap tooltip instance
        var existingTooltip = bootstrap.Tooltip.getInstance(this);
        if (existingTooltip) {
            existingTooltip.dispose();
        }
        
        // Set Bootstrap tooltip attributes
        $itemInfo.attr({
            'data-bs-toggle': 'tooltip',
            'data-bs-html': 'true',
            'data-bs-trigger': 'hover',
            'data-bs-placement': 'right',
            'title': popupData.data
        });
        
        // Remove the custom data-popup attribute since we're using Bootstrap now
        $itemInfo.removeAttr('data-popup');
        
        // Initialize Bootstrap tooltip with offset to move it more to the right
        try {
            new bootstrap.Tooltip(this, {
                placement: 'right',
                html: true,
                trigger: 'hover',
                offset: [0, 15] // [x, y] offset - move 15px to the right
            });
        } catch (e) {
            console.error('Error initializing Bootstrap tooltip:', e);
        }
    });
}

// Ensure vault is loaded when tab is shown - helper function
function ensureVaultLoaded($container) {
    var $vault = $container.find('#vault');
    if ($vault.length > 0 && ($vault.is(':empty') || $vault.html().trim() === '')) {
        // Try to find showVault function in global scope
        // The showVault function should be defined in the loaded script
        if (typeof window.showVault === 'function') {
            try {
                window.showVault();
            } catch (e) {
                console.log('Error calling showVault:', e);
            }
        } else {
            // If showVault is not yet available, wait a bit and try again
            // This handles cases where script execution is delayed
            setTimeout(function() {
                if (typeof window.showVault === 'function') {
                    try {
                        window.showVault();
                    } catch (e) {
                        console.log('Retry calling showVault:', e);
                    }
                }
            }, 150);
        }
    }
}

// Auto-initialize vault tooltips when vault content is loaded
// Watch for changes to #vault container using MutationObserver
$(function() {
    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function(mutations) {
            var shouldInit = false;
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    for (var i = 0; i < mutation.addedNodes.length; i++) {
                        var node = mutation.addedNodes[i];
                        if (node.nodeType === 1) { // Element node
                            var $node = $(node);
                            // Check if vault grid or vault items were added
                            if ($node.hasClass('vault-grid') || 
                                $node.find('.vault-grid').length > 0 ||
                                $node.hasClass('vault-slot-filled') ||
                                $node.find('.vault-slot-filled').length > 0) {
                                shouldInit = true;
                                break;
                            }
                        }
                    }
                }
            });
            
            if (shouldInit) {
                setTimeout(function() {
                    initVaultTooltips();
                }, 150);
            }
        });
        
        // Observe #vault if it exists, or watch document for when it's created
        function setupObserver() {
            var $vault = $('#vault');
            if ($vault.length > 0) {
                observer.observe($vault[0], {
                    childList: true,
                    subtree: true
                });
            } else {
                // If vault doesn't exist yet, observe document body
                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            }
        }
        
        setupObserver();
        
        // Re-setup if vault is created later
        setInterval(function() {
            var $vault = $('#vault');
            if ($vault.length > 0 && !$vault.data('observer-setup')) {
                $vault.data('observer-setup', true);
                observer.observe($vault[0], {
                    childList: true,
                    subtree: true
                });
            }
        }, 1000);
    }
});

// Show message in a message container
function showMessage(containerId, code, message) {
    var $container = $('#' + containerId);
    if ($container.length > 0) {
        var alertClass = code === 'ok' ? 'alert-success' : 'alert-danger';
        $container.html('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
            escapeHtml(message) +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
            '</div>');
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $container.find('.alert').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
}

// Handle special cases
function handleSpecialCases(moduleName, submodule) {
    // Initialize Facebook for register page
    if (moduleName === 'auth' && submodule === 'register') {
        initFacebook(true);
    }

    // Handle fortumo special case
    if (moduleName == "user" && submodule == "fortumo") {
        fortumoLoaded = true;
    }
}

// Function to clear dynamic modules and restore page content
function clearDynamicModules() {
    // Hide and clear dynamic containers
    $('#admin-module-container, #user-module-container').hide().empty();
    // Show all regular page content
    $('#main-content .col-12 > *:not(#admin-module-container, #user-module-container)').show();
}

// Handle admin dropdown navigation - URL-based
// Only handle clicks on actual dropdown items, not the toggle button
$(document).on('click', 'a.dropdown-item[data-module="admin"]', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var module = $(this).data('admin-module');
    if (module) {
        // Close dropdown before navigation
        var $dropdown = $(this).closest('.dropdown-menu');
        if ($dropdown.length) {
            var dropdownToggle = $dropdown.prev('.dropdown-toggle').get(0);
            if (dropdownToggle && typeof bootstrap !== 'undefined') {
                var dropdown = bootstrap.Dropdown.getInstance(dropdownToggle);
                if (dropdown) {
                    dropdown.hide();
                }
            }
        }
        // Navigate to URL with ?page=admin/module
        window.location.href = '?page=admin/' + module;
    }
    return false;
});

// Handle user dropdown navigation - URL-based
// Only handle clicks on actual dropdown items, not the toggle button
$(document).on('click', 'a.dropdown-item[data-module="user"]', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var module = $(this).data('user-module');
    if (module) {
        // Close dropdown before navigation
        var $dropdown = $(this).closest('.dropdown-menu');
        if ($dropdown.length) {
            var dropdownToggle = $dropdown.prev('.dropdown-toggle').get(0);
            if (dropdownToggle && typeof bootstrap !== 'undefined') {
                var dropdown = bootstrap.Dropdown.getInstance(dropdownToggle);
                if (dropdown) {
                    dropdown.hide();
                }
            }
        }
        
        // Special case: webbank should navigate to webbank page
        if (module === 'webbank') {
            window.location.href = '?page=webbank';
            return false;
        }
        
        // Navigate to URL with ?page=user/module
        window.location.href = '?page=user/' + module;
    }
    return false;
});

// Handle characters navigation (direct URL navigation)
$(document).on('click', '.dropdown-item[data-module="characters"]', function(e) {
    e.preventDefault();
    e.stopPropagation();
    window.location.href = '?page=characters/characters';
    return false;
});

// Handle characters dropdown navigation (old handler - keeping for reference)

// Handle footer links that navigate to sections (home, rankings, etc.)
$(document).on('click', 'a[data-section]', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var section = $(this).data('section');
    if (section) {
        // Navigate to the page using URL navigation
        window.location.href = '?page=' + section;
    }
    return false;
});

// Handle content module navigation (for footer links)
$(document).on('click', 'a[data-module="content"]', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var module = $(this).data('content-module');
    if (module) {
        // Navigate to content page with module path
        window.location.href = '?page=content/' + module;
    }
    return false;
});

// Handle admin code form submission in dropdown
$(document).on('submit', '#adminCodeFormDropdown', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var form = $(this);
    var messageDiv = $('#adminCodeMessage');
    var submitBtn = form.find('button[type="submit"]');
    var $dropdownMenu = $('#adminDropdownMenu');
    
    messageDiv.html('').removeClass('text-success text-danger');
    submitBtn.prop('disabled', true).text('Submitting...');
    
    $.ajax({
        url: 'mods/admin/admin_code.php',
        type: 'POST',
        data: form.serialize(),
        success: function(response) {
            if (response && typeof response === 'string') {
                if (response.indexOf('Code accepted') !== -1 || response.indexOf('b4e673') !== -1) {
                    // Success - fetch updated admin menu HTML
                    messageDiv.html('<span class="text-success">Code accepted! Loading menu...</span>');
                    
                    // Get updated admin menu HTML
                    $.get('mods/admin/getAdminMenu.php', function(menuHtml) {
                        if (menuHtml) {
                            $dropdownMenu.html(menuHtml);
                            messageDiv.html('<span class="text-success">Code accepted!</span>');
                            // Keep dropdown open
                            var adminDropdown = bootstrap.Dropdown.getInstance(document.getElementById('adminDropdown'));
                            if (!adminDropdown) {
                                adminDropdown = new bootstrap.Dropdown(document.getElementById('adminDropdown'));
                            }
                            adminDropdown.show();
                        } else {
                            // Fallback: reload page
                            window.location.reload();
                        }
                    }).fail(function() {
                        // Fallback: reload page if endpoint doesn't exist
                        window.location.reload();
                    });
                } else if (response.indexOf('Wrong Admin Code') !== -1) {
                    messageDiv.html('<span class="text-danger">Wrong Admin Code.</span>');
                    submitBtn.prop('disabled', false).text('Submit');
                } else if (response.indexOf('can\'t be blank') !== -1) {
                    messageDiv.html('<span class="text-danger">Admin code can\'t be blank.</span>');
                    submitBtn.prop('disabled', false).text('Submit');
                } else {
                    messageDiv.html('<span class="text-danger">Invalid response.</span>');
                    submitBtn.prop('disabled', false).text('Submit');
                }
            } else {
                messageDiv.html('<span class="text-danger">Invalid response.</span>');
                submitBtn.prop('disabled', false).text('Submit');
            }
        },
        error: function() {
            messageDiv.html('<span class="text-danger">Error submitting code.</span>');
            submitBtn.prop('disabled', false).text('Submit');
        }
    });
    
    return false;
});

// Footer Contact Form Handler - Removed (footer removed)

$(function () {
    loadEventTimers();
    
    // Initialize Facebook plugin
    initFacebook();

    $('a.showhide').click(function () {
        $(this).next().toggle();
        return false;
    });
});
