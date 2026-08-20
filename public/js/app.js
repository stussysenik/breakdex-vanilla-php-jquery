/**
 * Breakdex — App Router & Bootstrap
 *
 * Hash-based SPA router. No library, no framework.
 *
 * @package Breakdex */

var App = (function () {

    /** Route patterns with param names. */
    var routes = [
        { pattern: /^#\/arsenal$/, screen: 'arsenal', params: {} },
        { pattern: /^#\/review$/, screen: 'review', params: {} },
        { pattern: /^#\/flow$/, screen: 'flow', params: {} },
        { pattern: /^#\/stats$/, screen: 'stats', params: {} },
        { pattern: /^#\/lab$/, screen: 'lab', params: {} },
        { pattern: /^#\/battle$/, screen: 'battle', params: {} },
        { pattern: /^#\/settings$/, screen: 'settings', params: {} },
        { pattern: /^#\/move\/([^\/]+)$/, screen: 'move_detail', params: ['id'] },
    ];

    /**
     * Initialize the app. */
    function init() {
        // Apply saved theme
        var theme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', theme);

        // Bind hash change
        $(window).on('hashchange', handleRoute);

        // Bind nav clicks for active state
        $(document).on('click', '.nav-item', function (e) {
            // Let hashchange handle it — this just gives instant visual feedback
        });

        // Handle initial route
        handleRoute();

        // Register service worker
        registerServiceWorker();

        // Track connectivity
        trackConnectivity();

        // Update review badge
        updateReviewBadge();
    }

    /**
     * Parse current hash and mount the matching screen. */
    function handleRoute() {
        var hash = window.location.hash || '#/arsenal';

        // Default to arsenal if no hash
        if (hash === '' || hash === '#') {
            window.location.hash = '#/arsenal';
            return;
        }

        // Match route
        for (var i = 0; i < routes.length; i++) {
            var route = routes[i];
            var match = hash.match(route.pattern);
            if (match) {
                // Extract params
                var params = {};
                if (route.params && route.params.length > 0) {
                    route.params.forEach(function (name, idx) {
                        params[name] = match[idx + 1];
                    });
                }

                Screens.mount(route.screen, params);
                return;
            }
        }

        // No match — 404
        Screens.mount('not_found', {});
    }

    /**
     * Register the service worker for PWA. */
    function registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(function (err) {
                console.warn('SW registration failed:', err);
            });
        }
    }

    /**
     * Track online/offline status. */
    function trackConnectivity() {
        function setOnline() {
            $('#offline-banner').prop('hidden', true);
        }

        function setOffline() {
            $('#offline-banner').prop('hidden', false);
        }

        window.addEventListener('online', setOnline);
        window.addEventListener('offline', setOffline);

        // Initial state
        if (!navigator.onLine) {
            setOffline();
        }
    }

    /**
     * Update the review badge count. */
    function updateReviewBadge() {
        if (!navigator.onLine) return;

        API.get('review', { action: 'due' }).then(function (data) {
            var count = data.due_count || 0;
            var $badge = $('#review-badge');
            if (count > 0) {
                $badge.text(count > 99 ? '99+' : count).prop('hidden', false);
            } else {
                $badge.prop('hidden', true);
            }
        }).catch(function () {
            // Silently fail — badge is non-critical
        });
    }

    // Bootstrap on DOM ready
    $(document).ready(init);

    return { updateReviewBadge: updateReviewBadge };
})();
