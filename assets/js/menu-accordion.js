/**
 * Menu Accordion System - Senior UI/UX Design
 * Provides collapsible menu groups with state persistence
 */

(function($) {
    'use strict';

    // Initialize accordion on page load
    $(document).ready(function() {
        initMenuAccordion();
    });

    function initMenuAccordion() {
        // Restore saved state from localStorage
        restoreAccordionState();

        // Attach click handlers to all menu group headers
        $('.menu-group-header').on('click', function() {
            var $header = $(this);
            var $content = $header.siblings('.menu-group-content');
            var groupId = $header.data('group');
            var isExpanded = $content.hasClass('expanded');

            // If clicking an already expanded group, collapse it
            // Otherwise, expand it (which will auto-collapse others)
            if (isExpanded) {
                collapseGroup($header, $content, groupId);
            } else {
                expandGroup($header, $content, groupId);
            }
        });

        // Auto-expand group if it contains the active link
        autoExpandActiveGroup();
    }

    function expandGroup($header, $content, groupId) {
        // Collapse ALL other groups across ALL accordions on the page
        $('.menu-group-header').not($header).each(function() {
            var $otherHeader = $(this);
            var $otherContent = $otherHeader.siblings('.menu-group-content');
            var otherGroupId = $otherHeader.data('group');
            collapseGroup($otherHeader, $otherContent, otherGroupId);
        });
        
        // Now expand the clicked group
        $header.addClass('active');
        $content.addClass('expanded');
        
        // Save state to localStorage
        saveAccordionState(groupId, true);
    }

    function collapseGroup($header, $content, groupId) {
        $header.removeClass('active');
        $content.removeClass('expanded');
        
        // Save state to localStorage
        saveAccordionState(groupId, false);
    }

    function saveAccordionState(groupId, isExpanded) {
        try {
            var state = JSON.parse(localStorage.getItem('menuAccordionState') || '{}');
            state[groupId] = isExpanded;
            localStorage.setItem('menuAccordionState', JSON.stringify(state));
        } catch (e) {
            // Ignore localStorage errors (e.g., private browsing mode)
            console.warn('Could not save accordion state:', e);
        }
    }

    function restoreAccordionState() {
        try {
            var state = JSON.parse(localStorage.getItem('menuAccordionState') || '{}');
            var expandedGroup = null;
            
            // Find the first group that should be expanded across ALL accordions
            $('.menu-group-header').each(function() {
                var $header = $(this);
                var $content = $header.siblings('.menu-group-content');
                var groupId = $header.data('group');
                
                // Check if this group should be expanded
                var shouldExpand = state.hasOwnProperty(groupId) 
                    ? state[groupId] 
                    : $content.hasClass('expanded');
                
                if (shouldExpand && !expandedGroup) {
                    expandedGroup = { header: $header, content: $content, groupId: groupId };
                } else {
                    // Collapse all others
                    collapseGroup($header, $content, groupId);
                }
            });
            
            // Expand the first group that should be expanded (or first expanded by default)
            if (expandedGroup) {
                expandGroup(expandedGroup.header, expandedGroup.content, expandedGroup.groupId);
            } else {
                // If no saved state, expand the first group marked as expanded by default
                var $firstExpanded = $('.menu-group-content.expanded').first();
                if ($firstExpanded.length > 0) {
                    var $header = $firstExpanded.siblings('.menu-group-header');
                    expandGroup($header, $firstExpanded, $header.data('group'));
                }
            }
        } catch (e) {
            // Ignore localStorage errors
            console.warn('Could not restore accordion state:', e);
            
            // Fallback: expand first expanded group across all accordions
            var $firstExpanded = $('.menu-group-content.expanded').first();
            if ($firstExpanded.length > 0) {
                var $header = $firstExpanded.siblings('.menu-group-header');
                expandGroup($header, $firstExpanded, $header.data('group'));
            }
        }
    }

    function autoExpandActiveGroup() {
        // Find the active menu link (if any)
        var $activeLink = $('.menu a.active, .menu a[href*="' + window.location.hash + '"]').first();
        
        if ($activeLink.length > 0) {
            // Find the parent menu group
            var $menuGroup = $activeLink.closest('.menu-group');
            
            if ($menuGroup.length > 0) {
                var $header = $menuGroup.find('.menu-group-header');
                var $content = $menuGroup.find('.menu-group-content');
                var groupId = $header.data('group');
                
                // Expand the group containing the active link
                expandGroup($header, $content, groupId);
            }
        }
    }

    // Handle hash changes (for single-page app navigation)
    $(window).on('hashchange', function() {
        autoExpandActiveGroup();
    });

})(jQuery);

