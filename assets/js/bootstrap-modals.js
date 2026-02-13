/**
 * Bootstrap Modals and Dropdowns Handler
 * Uses only Bootstrap's built-in API and events
 */

jQuery(document).ready(function($) {
    // Resources Popover - Initialize and auto-reload on show
    var resourcesPopoverBtn = document.getElementById('resourcesPopover');
    if (resourcesPopoverBtn && typeof bootstrap !== 'undefined') {
        // Get content from hidden element
        var contentElement = document.getElementById('resourcesPopoverContent');
        if (!contentElement) {
            console.error('Resources popover content element not found');
            return;
        }
        var popoverContent = contentElement.innerHTML;
        
        if (!popoverContent || popoverContent.trim() === '') {
            console.error('Resources popover content is empty');
            return;
        }
        
        // Check if popover is already initialized to avoid double initialization
        var existingPopover = bootstrap.Popover.getInstance(resourcesPopoverBtn);
        if (!existingPopover) {
            var popover = new bootstrap.Popover(resourcesPopoverBtn, {
                html: true,
                placement: 'bottom',
                content: popoverContent,
                trigger: 'click',
                offset: [0, 8],
                fallbackPlacements: ['bottom-start', 'bottom-end', 'top', 'top-start', 'top-end']
            });
        }
        
        // Flag to prevent multiple simultaneous updates
        var isUpdating = false;
        
        // Reload resources when popover is about to show
        resourcesPopoverBtn.addEventListener('show.bs.popover', function(e) {
            if (isUpdating) {
                return;
            }
            isUpdating = true;
            // Update the hidden element content first (synchronously if possible)
            $.get('mods/user/userCredits.php', function(data) {
                if (data && data.credits) {
                    $('#headerCredits').text(data.credits);
                    $('#popoverCredits').text(data.credits);
                }
            }, 'json');
            
            $.get('mods/user/userRena.php', function(data) {
                if (data && data.rena) {
                    $('#popoverRena').text(data.rena);
                }
            }, 'json');
            
            $.get('mods/user/userItemsInBank.php', function(data) {
                if (data && Array.isArray(data)) {
                    data.forEach(function(item) {
                        var selector = '#popover' + item.key.charAt(0).toUpperCase() + item.key.slice(1);
                        if ($(selector).length) {
                            $(selector).text(item.count);
                        }
                    });
                }
                isUpdating = false;
            }, 'json');
        });
        
        // Update popover DOM directly after it's shown (update text only, no re-render)
        resourcesPopoverBtn.addEventListener('shown.bs.popover', function() {
            if (isUpdating) {
                return;
            }
            // Update text content directly in DOM to avoid re-render loop
            // Don't call setContent() as it causes re-renders
            var popoverBody = document.querySelector('.popover .popover-body');
            if (popoverBody) {
                // Update credits
                var creditsEl = popoverBody.querySelector('#popoverCredits');
                if (creditsEl && $('#popoverCredits').length) {
                    creditsEl.textContent = $('#popoverCredits').text();
                }
                // Update rena
                var renaEl = popoverBody.querySelector('#popoverRena');
                if (renaEl && $('#popoverRena').length) {
                    renaEl.textContent = $('#popoverRena').text();
                }
                // Update zen
                var zenEl = popoverBody.querySelector('#popoverZen');
                if (zenEl && $('#popoverZen').length) {
                    zenEl.textContent = $('#popoverZen').text();
                }
                // Update bank items
                $('#resourcesPopoverContent [id^="popover"]').each(function() {
                    var id = $(this).attr('id');
                    if (id && id !== 'popoverCredits' && id !== 'popoverRena' && id !== 'popoverZen') {
                        var targetEl = popoverBody.querySelector('#' + id);
                        if (targetEl) {
                            targetEl.textContent = $(this).text();
                        }
                    }
                });
            }
        });
    }

    // Auth Modal - Handle form switching
    var authModal = document.getElementById('authModal');
    if (authModal) {
        authModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            // Check if mode was set programmatically
            var mode = this.getAttribute('data-current-mode') || (button ? button.getAttribute('data-bs-mode') : 'login');
            
            if (mode === 'register') {
                switchAuthForm('register');
            } else {
                switchAuthForm('login');
            }
            // Clear the stored mode
            this.removeAttribute('data-current-mode');
        });
        
        authModal.addEventListener('shown.bs.modal', function() {
            // Focus first input when modal is shown
            var firstInput = authModal.querySelector('#authLoginForm:not([style*="display: none"]) input, #authRegisterForm:not([style*="display: none"]) input');
            if (!firstInput) {
                firstInput = authModal.querySelector('input:not([type="hidden"])');
            }
            if (firstInput) {
                firstInput.focus();
            }
        });
        
        authModal.addEventListener('hidden.bs.modal', function() {
            // Reset forms when modal is closed
            $('#authLoginForm, #authRegisterForm form').trigger('reset');
            $('#loginMessageContainer, #registerMessageContainer').addClass('d-none').removeClass('d-block');
            $('#loginMessageModal, #registerMessageModal').removeClass('alert-success alert-danger alert-info').text('');
            $('#modal-username-info, #modal-password-info, #modal-email-info, #modal-fb-status').text('');
            $('#registerSubmitBtn').prop('disabled', true);
            switchAuthForm('login');
        });
    }

    // Switch auth form function
    function switchAuthForm(type) {
        var loginForm = $('#authLoginForm');
        var registerForm = $('#authRegisterForm');
        var title = $('#authModalLabel');
        
        if (type === 'register') {
            loginForm.hide();
            registerForm.show();
            title.text('Register');
        } else {
            loginForm.show();
            registerForm.hide();
            title.text('Login');
        }
    }
    
    // Handle form switch links
    $(document).on('click', '[data-bs-target="#authModal"][data-bs-mode]', function(e) {
        e.preventDefault();
        var mode = $(this).data('bs-mode');
        var modalElement = document.getElementById('authModal');
        if (modalElement) {
            // Store mode in modal element for the show event handler
            modalElement.setAttribute('data-current-mode', mode);
            // Switch form before opening modal
            switchAuthForm(mode);
            // Open the modal
            var modal = new bootstrap.Modal(modalElement);
            modal.show();
        }
    });

    // Login form submission - AJAX using $.post
    $('#loginFormModal').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var messageDiv = $('#loginMessageModal');
        var messageContainer = $('#loginMessageContainer');
        
        messageContainer.removeClass('d-none').addClass('d-block');
        messageDiv.removeClass('alert-success alert-danger alert-info').text('');
        
        $.post('mods/auth/login.php', form.serialize(), function(response) {
            if (typeof response === 'string') {
                try {
                    response = JSON.parse(response);
                } catch(e) {
                    messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text('An error occurred. Please try again.');
                    return;
                }
            }
            
            if (response && response.code === 'ok') {
                // Login successful - close modal and reload
                if (typeof showAlert === 'function') {
                    showAlert('success', 'Login successful!');
                }
                var modal = bootstrap.Modal.getInstance(document.getElementById('authModal'));
                if (modal) {
                    modal.hide();
                }
                setTimeout(function() {
                    window.location.reload();
                }, 500);
            } else {
                var msg = (response && response.message) ? response.message : 'Login failed';
                if (typeof showAlert === 'function') {
                    showAlert('danger', msg);
                }
                messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text(msg);
            }
        }, 'json').fail(function(xhr) {
            var msg = 'An error occurred. Please try again.';
            try {
                var response = JSON.parse(xhr.responseText);
                if (response.message) msg = response.message;
            } catch(e) {}
            if (typeof showAlert === 'function') {
                showAlert('danger', msg);
            }
            messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text(msg);
        });
    });

    // Register form - username validation
    $('#modal-reg-username').on('keyup', function() {
        var username = $(this).val();
        var infoDiv = $('#modal-username-info');
        
        if (username.length > 0) {
            var filter = /^([a-zA-Z0-9\-\_])+$/;
            if (username.length < 3) {
                infoDiv.html("<span class='text-danger'>Minimum 3 characters.</span>");
            } else if (!filter.test(username)) {
                infoDiv.html("<span class='text-danger'>Invalid characters.</span>");
            } else {
                $.post('mods/auth/register.php', {
                    submit: 'check_username',
                    username: username
                }, function(data) {
                    if (data == "1") {
                        infoDiv.html("<span class='text-danger'>Username already taken.</span>");
                    } else {
                        infoDiv.html("<span class='text-success'>Username OK.</span>");
                    }
                });
            }
        } else {
            infoDiv.html('');
        }
    });

    // Register form - password validation
    $('#modal-reg-password').on('keyup', function() {
        var password = $(this).val();
        var infoDiv = $('#modal-password-info');
        
        if (password.length > 0) {
            if (password.length < 6) {
                infoDiv.html("<span class='text-danger'>Minimum 6 characters.</span>");
            } else {
                infoDiv.html("<span class='text-success'>Password OK.</span>");
            }
        } else {
            infoDiv.html('');
        }
    });

    // Register form - email validation
    $('#modal-reg-email').on('keyup', function() {
        var email = $(this).val();
        var infoDiv = $('#modal-email-info');
        
        if (email.length > 0) {
            var emailFilter = /^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
            if (!emailFilter.test(email)) {
                infoDiv.html("<span class='text-danger'>Invalid email format.</span>");
            } else {
                $.post('mods/auth/register.php', {
                    submit: 'check_email',
                    email: email
                }, function(data) {
                    if (data == "1") {
                        infoDiv.html("<span class='text-danger'>Email already used.</span>");
                    } else {
                        infoDiv.html("<span class='text-success'>Email OK.</span>");
                    }
                });
            }
        } else {
            infoDiv.html('');
        }
    });

    // Register form submission - AJAX using $.post
    $('#registerFormModal').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var messageDiv = $('#registerMessageModal');
        var messageContainer = $('#registerMessageContainer');
        
        messageContainer.removeClass('d-none').addClass('d-block');
        messageDiv.removeClass('alert-success alert-danger alert-info').text('');
        
        var formData = form.serializeArray();
        formData.push({name: 'submit', value: 'register_account'});
        
        $.post('mods/auth/register.php', $.param(formData), function(response) {
            if (typeof response === 'string') {
                try {
                    response = JSON.parse(response);
                } catch(e) {
                    messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text('An error occurred. Please try again.');
                    return;
                }
            }
            
            if (response && response.code === 'ok') {
                if (typeof showAlert === 'function') {
                    showAlert('success', 'Registration successful!');
                }
                messageDiv.removeClass('alert-danger alert-info').addClass('alert-success').text(response.message);
                form.find('input[type="text"], input[type="email"], input[type="password"]').attr('disabled', 'disabled');
                form.find('button[type="submit"]').attr('disabled', 'disabled').text('Registration Successful!');
                
                setTimeout(function() {
                    var modal = bootstrap.Modal.getInstance(document.getElementById('authModal'));
                    if (modal) {
                        modal.hide();
                    }
                    window.location.reload();
                }, 1500);
            } else {
                var msg = (response && response.message) ? response.message : 'Registration failed';
                if (typeof showAlert === 'function') {
                    showAlert('danger', msg);
                }
                messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text(msg);
            }
        }, 'json').fail(function(xhr) {
            var msg = 'An error occurred. Please try again.';
            try {
                var response = JSON.parse(xhr.responseText);
                if (response.message) msg = response.message;
            } catch(e) {}
            if (typeof showAlert === 'function') {
                showAlert('danger', msg);
            }
            messageDiv.removeClass('alert-success alert-info').addClass('alert-danger').text(msg);
        });
    });

    // Language dropdown - update flag icon when selected
    $('#languageDropdown .dropdown-item').on('click', function(e) {
        var lang = $(this).data('lang');
        if (lang) {
            var flagImg = $('#currentLangFlag');
            var flags = {
                'bg': 'images/bg.png',
                'us': 'images/us.png',
                'es': 'images/es.png'
            };
            if (flags[lang] && flagImg.length) {
                flagImg.attr('src', flags[lang]);
            }
            // Language change happens via link href, dropdown will auto-close
        }
    });
});
