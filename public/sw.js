/**
 * Service Worker
 * @see https://developers.google.com/web/fundamentals/primers/service-workers
 */

const CACHE_NAME = 'SmileAgile-v%%VERSION%%';
const urlsToCache = [
    '/',
    // '/css/v%%VERSION%%/main.min.css',
    // '/js/v%%VERSION%%/main.min.js',
    '/images/favicon-32.png',
    '/images/favicon-192.png',
    '/views/guest/documentation',
    '/views/guest/about',
    '/views/guest/contact',
    '/views/guest/changelog'
];

self.addEventListener('install', function(event) {
    //--- Clear the cache from previous setup
    event.waitUntil(
        caches.keys().then(function(cacheNames) {
            return Promise.all(
                cacheNames.map(function(cacheName) {
                    console.info("Clear: " + cacheName);
                    return caches.delete(cacheName);
                })
            );
        })
    );

    //--- Caches urlsToCache entries
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function(cache) {
                console.info('Opened cache');
                return cache.addAll(urlsToCache);
            })
    );
});

self.addEventListener('fetch', function(event) {
    event.respondWith(
        caches.match(event.request)
            .then(function(response) {
                    // Cache hit - return response
                    if (response) {
                        console.info('Hit cache: ' + event.request.url);
                        return response;
                    }
                    console.info('NOT hit cache: ' + event.request.url);
                    return fetch(event.request);
                }
            )
    );
});
