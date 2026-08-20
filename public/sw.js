/**
 * Breakdex — Service Worker
 *
 * PWA offline support. Cache-first for app shell, network-first for API.
 */

var CACHE_NAME = 'breakdex-v1';

// App shell files to cache
var SHELL_FILES = [
    '/',
    '/index.html',
    '/css/style.css',
    '/css/frame.css',
    '/css/nav.css',
    '/css/components.css',
    '/js/api.js',
    '/js/fsrs.js',
    '/js/toast.js',
    '/js/screens.js',
    '/js/app.js',
    '/js/screens/arsenal.js',
    '/js/screens/review.js',
    '/js/screens/flow.js',
    '/js/screens/stats.js',
    '/js/screens/lab.js',
    '/js/screens/battle.js',
    '/js/screens/settings.js',
    '/js/screens/move_detail.js',
    '/vendor/jquery-3.7.1.min.js',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/manifest.webmanifest',
];

/**
 * Install: cache the app shell. */
self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(SHELL_FILES);
        })
    );
    self.skipWaiting();
});

/**
 * Activate: clean up old caches. */
self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.map(function (key) {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

/**
 * Fetch: cache-first for shell, network-first for API. */
self.addEventListener('fetch', function (event) {
    var url = new URL(event.request.url);

    // API requests — network first, fallback to cache
    if (url.pathname === '/index.php' || url.pathname.endsWith('index.php')) {
        event.respondWith(
            fetch(event.request)
                .then(function (response) {
                    // Cache successful GET responses
                    if (event.request.method === 'GET' && response.ok) {
                        var clone = response.clone();
                        caches.open(CACHE_NAME).then(function (cache) {
                            cache.put(event.request, clone);
                        });
                    }
                    return response;
                })
                .catch(function () {
                    return caches.match(event.request);
                })
        );
        return;
    }

    // Static assets — cache first, fallback to network
    event.respondWith(
        caches.match(event.request).then(function (cached) {
            return cached || fetch(event.request).then(function (response) {
                // Cache new static assets
                if (response.ok) {
                    var clone = response.clone();
                    caches.open(CACHE_NAME).then(function (cache) {
                        cache.put(event.request, clone);
                    });
                }
                return response;
            });
        })
    );
});
