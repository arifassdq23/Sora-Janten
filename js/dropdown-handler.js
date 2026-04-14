// Enhanced navbar dropdown handler
(function($) {
    'use strict';
    
    $(document).ready(function() {
        // Improved dropdown handling
        var dropdownHandled = false;
        
        // Desktop dropdown on hover 
        function enableDesktopDropdown() {
            // Only on desktop
            if ($(window).width() <= 992) {
                return;
            }
            
            $('.navbar .dropdown').each(function() {
                var $dropdown = $(this);
                var $toggle = $dropdown.find('.dropdown-toggle');
                var $menu = $dropdown.find('.dropdown-menu');
                
                $dropdown.on('mouseenter', function() {
                    // Use Bootstrap API instead of click trigger
                    $toggle.dropdown('show');
                    $menu.addClass('show');
                    $toggle.attr('aria-expanded', 'true');
                }).on('mouseleave', function() {
                    $toggle.dropdown('hide');
                    $menu.removeClass('show');
                    $toggle.attr('aria-expanded', 'false');
                });
            });
        }
        
        // Mobile/Tablet dropdown on click (Bootstrap default)
        function disableDesktopDropdown() {
            if ($(window).width() > 992) {
                return;
            }
            
            // Remove hover handlers
            $('.navbar .dropdown').off('mouseenter mouseleave');
        }
        
        // Initialize on load
        enableDesktopDropdown();
        disableDesktopDropdown();
        
        // Re-initialize on resize
        $(window).resize(function() {
            enableDesktopDropdown();
            disableDesktopDropdown();
        });
        
        // Ensure dropdown can be clicked on all devices
        $(document).on('click', '.navbar .dropdown-toggle', function(e) {
            var $dropdown = $(this).closest('.dropdown');
            var isOpen = $dropdown.find('.dropdown-menu').hasClass('show');
            
            // On mobile/collapsed view, allow Bootstrap to handle it
            if ($('.navbar-toggler').is(':visible')) {
                // Toggler is visible = mobile view
                // Let Bootstrap handle it
                return true;
            }
            
            // On desktop, we control it
            if (!isOpen) {
                $(this).dropdown('show');
                $dropdown.find('.dropdown-menu').addClass('show');
            }
        });
    });
    
})(jQuery);
