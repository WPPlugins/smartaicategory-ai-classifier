/**
 * Smartaicategory Admin UI - Help System JavaScript
 * Gère les interactions du système d'aide
 */

(function($) {
    'use strict';

    // Help Toggle
    $(document).ready(function() {
        $('.wrap').first().addClass('smart-ai-admin');

        // Toggle help containers
        $('.smart-ai-help-toggle').on('click', function(e) {
            e.preventDefault();
            const helpId = $(this).attr('data-target') ||
                          $(this).attr('onclick')?.match(/getElementById\('([^']+)'\)/)?.[1];

            if (helpId) {
                const $help = $('#' + helpId);
                const isOpen = $help.hasClass('show');
                $help.toggleClass('show').prop('hidden', isOpen);
                $(this).attr('aria-expanded', String(!isOpen));
            }
        });

        // Close help on X button
        $('.smart-ai-help-close').on('click', function(e) {
            e.preventDefault();
            const $help = $(this).closest('.smart-ai-help-container');
            $help.removeClass('show').prop('hidden', true);
            $('[data-target="' + $help.attr('id') + '"]').attr('aria-expanded', 'false');
        });

        // Menu stability
        ensureMenuStability();

        // Page footer buttons
        enhanceBottomButtons();
    });

    /**
     * Ensure menu items don't shrink on click
     */
    function ensureMenuStability() {
        $('.smart-ai-nav-btn, .smart-ai-nav-buttons').on('mousedown', function() {
            $(this).addClass('active');
        }).on('mouseup', function() {
            setTimeout(() => {
                $(this).removeClass('active');
            }, 100);
        });

        // Prevent icon size changes
        $('.smart-ai-nav-icon').css({
            'display': 'inline-flex',
            'align-items': 'center',
            'justify-content': 'center',
            'flex-shrink': 0
        });
    }

    /**
     * Enhance bottom buttons with smooth transitions
     */
    function enhanceBottomButtons() {
        $('.smart-ai-page-footer .button').on('click', function() {
            $(this).blur(); // Remove focus outline
        }).on('focus', function() {
            // Keep focus visible for accessibility
            if (!$(this).is(':focus-visible')) {
                $(this).blur();
            }
        });
    }

    // Export for use in other modules
    window.SmartAIAdminUI = {
        toggleHelp: function(containerId) {
            $('#' + containerId).toggleClass('show');
        },
        closeHelp: function(containerId) {
            $('#' + containerId).removeClass('show');
        },
        openHelp: function(containerId) {
            $('#' + containerId).addClass('show').prop('hidden', false);
        }
    };

})(jQuery);
