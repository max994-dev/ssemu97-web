/**
 * Search Autocomplete Handler
 * Provides autocomplete functionality for header search
 */

jQuery(document).ready(function($) {
    var $input = $('#headerSearchInput');
    var $type = $('#headerSearchType');
    var $autocomplete = $('#searchAutocomplete');
    var autocompleteTimeout;
    var currentRequest = null;
    
    // Update placeholder when type changes
    $type.on('change', function() {
        var placeholder = $(this).val() == '1' ? 'Search characters...' : 'Search guilds...';
        $input.attr('placeholder', placeholder);
        // Clear autocomplete if open
        $autocomplete.removeClass('show');
        // Trigger search if input has value
        var query = $input.val().trim();
        if (query.length >= 2) {
            performSearch(query);
        }
    });
    
    // Hide autocomplete when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.header-search-wrapper').length) {
            $autocomplete.removeClass('show');
        }
    });
    
    // Handle input
    $input.on('input', function() {
        var query = $(this).val().trim();
        
        clearTimeout(autocompleteTimeout);
        
        if (query.length < 2) {
            $autocomplete.removeClass('show');
            return;
        }
        
        autocompleteTimeout = setTimeout(function() {
            performSearch(query);
        }, 300);
    });
    
    // Handle focus
    $input.on('focus', function() {
        var query = $(this).val().trim();
        if (query.length >= 2) {
            performSearch(query);
        }
    });
    
    // Handle keyboard navigation
    $input.on('keydown', function(e) {
        var $items = $autocomplete.find('.search-autocomplete-item');
        var $active = $items.filter('.active');
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if ($active.length) {
                var $next = $active.next();
                $active.removeClass('active');
                if ($next.length) {
                    $next.addClass('active');
                } else {
                    $items.first().addClass('active');
                }
            } else {
                $items.first().addClass('active');
            }
            scrollToActive();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if ($active.length) {
                var $prev = $active.prev();
                $active.removeClass('active');
                if ($prev.length) {
                    $prev.addClass('active');
                } else {
                    $items.last().addClass('active');
                }
            } else {
                $items.last().addClass('active');
            }
            scrollToActive();
        } else if (e.key === 'Enter' && $active.length) {
            e.preventDefault();
            $active[0].click();
        } else if (e.key === 'Escape') {
            $autocomplete.removeClass('show');
            $input.blur();
        }
    });
    
    function scrollToActive() {
        var $active = $autocomplete.find('.search-autocomplete-item.active');
        if ($active.length) {
            var scrollTop = $autocomplete.scrollTop();
            var itemTop = $active.position().top + scrollTop;
            var itemHeight = $active.outerHeight();
            var containerHeight = $autocomplete.height();
            
            if (itemTop < scrollTop) {
                $autocomplete.scrollTop(itemTop);
            } else if (itemTop + itemHeight > scrollTop + containerHeight) {
                $autocomplete.scrollTop(itemTop + itemHeight - containerHeight);
            }
        }
    }
    
    function performSearch(query) {
        // Cancel previous request if still pending
        if (currentRequest && currentRequest.readyState !== 4) {
            currentRequest.abort();
        }
        
        $autocomplete.html('<div class="search-autocomplete-loading">Searching</div>').addClass('show');
        
        currentRequest = $.ajax({
            url: 'mods/search/search-autocomplete.php',
            method: 'GET',
            data: {
                q: query,
                type: $type.val() || 1
            },
            dataType: 'json',
            success: function(data) {
                displayResults(data.results, query);
            },
            error: function() {
                $autocomplete.html('<div class="search-autocomplete-empty">Error loading results</div>');
            }
        });
    }
    
    function displayResults(results, query) {
        if (results.length === 0) {
            $autocomplete.html('<div class="search-autocomplete-empty">No results found</div>');
            return;
        }
        
        var html = '';
        results.forEach(function(item) {
            var icon = item.type === 'character' ? '<i class="fas fa-sword"></i>' : '<i class="fas fa-building"></i>';
            var details = '';
            
            if (item.type === 'character') {
                details = '<span class="search-autocomplete-item-detail">Level: ' + item.level + '</span>' +
                         '<span class="search-autocomplete-item-detail">Resets: ' + item.resets + '</span>' +
                         '<span class="search-autocomplete-item-detail">' + item.class + '</span>';
            } else if (item.type === 'guild') {
                details = '<span class="search-autocomplete-item-detail">Score: ' + item.score + '</span>' +
                         '<span class="search-autocomplete-item-detail">Members: ' + item.members + '</span>' +
                         '<span class="search-autocomplete-item-detail">Master: ' + item.master + '</span>';
            }
            
            html += '<a href="' + item.url + '" class="search-autocomplete-item">' +
                   '<span class="search-autocomplete-item-icon">' + icon + '</span>' +
                   '<div class="search-autocomplete-item-content">' +
                   '<div class="search-autocomplete-item-name">' + highlightMatch(item.name, query) + '</div>' +
                   '<div class="search-autocomplete-item-details">' + details + '</div>' +
                   '</div>' +
                   '</a>';
        });
        
        $autocomplete.html(html);
        
        // Handle item clicks
        $autocomplete.find('.search-autocomplete-item').on('click', function() {
            $autocomplete.removeClass('show');
            $input.val('');
        });
    }
    
    function highlightMatch(text, query) {
        if (!query) return text;
        var regex = new RegExp('(' + query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
        return text.replace(regex, '<mark style="background: rgba(59, 130, 246, 0.3); color: #3b82f6; padding: 0 2px;">$1</mark>');
    }
});

