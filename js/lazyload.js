// Optimized Lazy Loading using Intersection Observer API
(function() {
    'use strict';

    // Helper function to set fallback images
    function setFallbackImage(img) {
        if (img.dataset.fallback) {
            img.src = img.dataset.fallback;
        } else {
            // Use default fallback based on image class or size
            if (img.classList.contains('main-img') || (img.naturalWidth && img.naturalWidth > 500)) {
                img.src = 'img/news-700x435-1.jpg';
            } else if (img.classList.contains('news-img') || (img.naturalWidth && img.naturalWidth > 200)) {
                img.src = 'img/news-500x280-1.jpg';
            } else {
                img.src = 'img/news-80x80-1.jpg';
            }
        }

        img.classList.remove('lazy-loading');
        img.classList.add('is-loaded');
        imageObserver.unobserve(img);
    }

    // Check if Intersection Observer is supported
    if (!('IntersectionObserver' in window)) {
        console.warn('Intersection Observer not supported, using standard loading');
        return;
    }

    // Configuration - preload images earlier for smoother experience
    const imageConfig = {
        root: null,
        rootMargin: '100px', // Preload 100px before entering viewport
        threshold: 0.1
    };

    // Create Intersection Observer
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;

                // Skip if already loaded
                if (img.classList.contains('is-loaded')) {
                    return;
                }

                // Add loading class immediately for smooth transition
                img.classList.add('lazy-loading');

                // Swap src and data-src with better preloading
                if (img.dataset.src) {
                    // Create a new Image object for preloading
                    const tempImg = new Image();

                    // Add loading indicator
                    img.classList.add('lazy-loading');

                    // Set up load handler
                    tempImg.onload = function() {
                        // Smooth transition to loaded image
                        img.src = img.dataset.src;
                        img.classList.remove('lazy-loading');
                        img.classList.add('is-loaded');

                        // Stop observing this image
                        imageObserver.unobserve(img);
                    };

                    tempImg.onerror = function() {
                        // If error, try fallback or use default image
                        console.warn('Failed to load image:', img.dataset.src);

                        // For external images, try the proxy thumbnail first
                        if (img.dataset.src.includes('thumb_proxy.php')) {
                            // Already tried proxy, use fallback
                            setFallbackImage(img);
                        } else if (img.dataset.src.match(/^https?:\/\//i)) {
                            // Try proxy thumbnail for external images
                            const proxyUrl = 'thumb_proxy.php?url=' + encodeURIComponent(img.dataset.src) + '&size=300';
                            tempImg.src = proxyUrl;
                            return; // Don't set fallback yet, try proxy first
                        } else {
                            setFallbackImage(img);
                        }
                    };

                    // Start loading
                    tempImg.src = img.dataset.src;

                    // Set a timeout to prevent hanging (longer for external images)
                    const timeout = img.dataset.src.match(/^https?:\/\//i) ? 15000 : 10000; // 15s for external, 10s for local
                    setTimeout(function() {
                        if (!img.classList.contains('is-loaded')) {
                            console.warn('Image load timeout:', img.dataset.src);
                            setFallbackImage(img);
                        }
                    }, timeout);

                } else if (img.dataset.srcset || img.dataset.src2x) {
                    // Handle srcset and high-DPI src2x
                    if (img.dataset.srcset) {
                        img.srcset = img.dataset.srcset;
                    }
                    if (img.dataset.src2x) {
                        if (img.srcset) {
                            img.srcset += ', ' + img.dataset.src2x + ' 2x';
                        } else {
                            img.srcset = img.dataset.src2x + ' 2x';
                        }
                    }
                    img.classList.remove('lazy-loading');
                    img.classList.add('is-loaded');
                    imageObserver.unobserve(img);
                }
            }
        });
    }, imageConfig);

    // Initialize lazy loading
    function initLazyLoading() {
        const lazyImages = document.querySelectorAll('img[data-src], img[data-srcset]');
        lazyImages.forEach(img => {
            // Only add lazy-loading class if not already loaded
            if (!img.classList.contains('is-loaded') && !img.classList.contains('lazy-loading')) {
                img.classList.add('lazy-loading');
                imageObserver.observe(img);
            }
        });
    }

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLazyLoading);
    } else {
        initLazyLoading();
    }

    // Handle dynamically added images (e.g., from load_more)
    const mutationObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === 1) { // Element node
                    const imgs = node.querySelectorAll ? node.querySelectorAll('img[data-src], img[data-srcset]') : [];
                    imgs.forEach(img => {
                        if (!img.classList.contains('lazy-loading') && !img.classList.contains('is-loaded')) {
                            img.classList.add('lazy-loading');
                            imageObserver.observe(img);
                        }
                    });
                    // Also check if the node itself is an image
                    if (node.tagName === 'IMG' && (node.dataset.src || node.dataset.srcset)) {
                        if (!node.classList.contains('lazy-loading') && !node.classList.contains('is-loaded')) {
                            node.classList.add('lazy-loading');
                            imageObserver.observe(node);
                        }
                    }
                }
            });
        });
    });

    // Start observing for changes in document
    mutationObserver.observe(document.body, {
        childList: true,
        subtree: true
    });

    // Generate blur placeholder with shimmer effect
    window.generatePlaceholder = function(color = '#f0f0f0') {
        const canvas = document.createElement('canvas');
        canvas.width = 20;
        canvas.height = 20;
        const ctx = canvas.getContext('2d');

        // Create gradient for shimmer effect
        const gradient = ctx.createLinearGradient(0, 0, 20, 0);
        gradient.addColorStop(0, color);
        gradient.addColorStop(0.5, '#e0e0e0');
        gradient.addColorStop(1, color);

        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 20, 20);
        return canvas.toDataURL();
    };

    // Cleanup
    window.addEventListener('beforeunload', function() {
        imageObserver.disconnect();
        mutationObserver.disconnect();
    });
})();
