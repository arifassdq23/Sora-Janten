// Preload critical images for faster initial load
(function() {
    'use strict';

    // Preload images that are above the fold
    function preloadCriticalImages() {
        const criticalImages = document.querySelectorAll('.main-img[data-src], .card-img-top[data-src]:nth-child(-n+3)');

        criticalImages.forEach(img => {
            if (img.dataset.src && !img.classList.contains('is-loaded')) {
                const tempImg = new Image();

                tempImg.onload = function() {
                    img.src = img.dataset.src;
                    img.classList.add('is-loaded');
                    img.classList.remove('lazy-loading');
                };

                tempImg.onerror = function() {
                    if (img.dataset.fallback) {
                        img.src = img.dataset.fallback;
                    }
                    img.classList.add('is-loaded');
                    img.classList.remove('lazy-loading');
                };

                // Start preloading immediately
                tempImg.src = img.dataset.src;
                img.classList.add('lazy-loading');
            }
        });
    }

    // Preload on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', preloadCriticalImages);
    } else {
        preloadCriticalImages();
    }

    // Also preload when new content is added (like load more)
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1 && node.querySelectorAll) {
                        const newCriticalImages = node.querySelectorAll('.main-img[data-src], .card-img-top[data-src]');
                        if (newCriticalImages.length > 0) {
                            // Small delay to ensure DOM is ready
                            setTimeout(preloadCriticalImages, 100);
                        }
                    }
                });
            }
        });
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });

})();
