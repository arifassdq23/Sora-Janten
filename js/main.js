(function ($) {
    "use strict";
    
    // Enhanced Dropdown on mouse hover - using Bootstrap API
    $(document).ready(function () {
        function updateDropdownBehavior() {
            var isDesktop = $(window).width() > 992;
            
            // Remove all previous handlers
            $('.navbar .dropdown').off('mouseenter mouseleave');
            
            if (isDesktop) {
                // Desktop: Show dropdown on hover
                $('.navbar .dropdown').on('mouseenter', function () {
                    var $toggle = $(this).find('.dropdown-toggle');
                    var $menu = $(this).find('.dropdown-menu');
                    
                    // Use Bootstrap API
                    if (typeof $toggle.dropdown === 'function') {
                        $toggle.dropdown('show');
                    }
                    $menu.addClass('show');
                    $toggle.attr('aria-expanded', 'true');
                    
                }).on('mouseleave', function () {
                    var $toggle = $(this).find('.dropdown-toggle');
                    var $menu = $(this).find('.dropdown-menu');
                    
                    if (typeof $toggle.dropdown === 'function') {
                        $toggle.dropdown('hide');
                    }
                    $menu.removeClass('show');
                    $toggle.attr('aria-expanded', 'false');
                });
            }
            // Mobile: Bootstrap default click behavior
        }
        
        updateDropdownBehavior();
        $(window).resize(updateDropdownBehavior);
    });
    
    
    // Back to top button
    $(window).scroll(function () {
        if ($(this).scrollTop() > 100) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    $('.back-to-top').click(function () {
        $('html, body').animate({scrollTop: 0}, 1500, 'easeInOutExpo');
        return false;
    });


    // Tranding carousel
    $(".tranding-carousel").owlCarousel({
        autoplay: true,
        smartSpeed: 2000,
        items: 1,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left"></i>',
            '<i class="fa fa-angle-right"></i>'
        ]
    });


    // Carousel item 1
    $(".carousel-item-1").owlCarousel({
        autoplay: true,
        smartSpeed: 1500,
        items: 1,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ]
    });

    // Carousel item 2
    $(".carousel-item-2").owlCarousel({
        autoplay: true,
        smartSpeed: 1000,
        margin: 30,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ],
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            }
        }
    });


    // Carousel item 3
    $(".carousel-item-3").owlCarousel({
        autoplay: true,
        smartSpeed: 1000,
        margin: 30,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ],
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            },
            992:{
                items:3
            }
        }
    });
    

    // Carousel item 4
    $(".carousel-item-4").owlCarousel({
        autoplay: true,
        smartSpeed: 1000,
        margin: 30,
        dots: false,
        loop: true,
        nav : true,
        navText : [
            '<i class="fa fa-angle-left" aria-hidden="true"></i>',
            '<i class="fa fa-angle-right" aria-hidden="true"></i>'
        ],
        responsive: {
            0:{
                items:1
            },
            576:{
                items:1
            },
            768:{
                items:2
            },
            992:{
                items:3
            },
            1200:{
                items:4
            }
        }
    });
    
    // add loaded class when images finish loading
    $('img').on('load', function(){
        $(this).addClass('loaded');
    });

    // AJAX newsletter subscription
    $('form[action="subscribe.php"]').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type=submit]').prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: $form.attr('action'),
            data: $form.serialize(),
            dataType: 'json'
        }).done(function(res) {
            var msg = res.message || (res.success ? 'Terkirim' : 'Gagal');
            var cls = res.success ? 'alert-success' : 'alert-danger';
            var $alert = $('<div class="alert ' + cls + '">' + msg + '</div>');
            $form.before($alert);
        }).fail(function() {
            $form.before('<div class="alert alert-danger">Terjadi kesalahan.</div>');
        }).always(function() {
            $btn.prop('disabled', false);
        });
    });


})(jQuery);

